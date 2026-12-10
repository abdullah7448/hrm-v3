<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\KpiDailyReport;
use App\Models\KpiMonthlyReview;
use App\Models\KpiTemplate;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use App\Services\Kpi\KpiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Numbers come from the "Buzzblu Hub - November 2026 KPI Report" sheet, so the
 * system must reproduce the sheet's scores for the same input data.
 */
class KpiReportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private KpiService $kpi;
    private Carbon $november;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 12:00:00');

        foreach (['Super Admin', 'Company Admin', 'Employee'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        $this->company = Company::create(['name' => 'Buzzblu Hub', 'email' => 'hub@test.com', 'status' => 'active']);
        $this->admin = $this->makeUser('HR Admin', 'admin@test.com');
        $this->admin->assignRole('Company Admin');

        $this->kpi = app(KpiService::class);
        $this->kpi->ensureDefaults($this->company->id);
        $this->november = Carbon::create(2026, 11, 1);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $name, string $email, ?string $template = null): User
    {
        $user = User::create([
            'company_id' => $this->company->id, 'name' => $name, 'email' => $email,
            'password' => bcrypt('password'), 'is_active' => true, 'employment_status' => 'active',
            'shift_type' => 'morning',
            'kpi_template_id' => $template ? KpiTemplate::where('company_id', $this->company->id)->where('key', $template)->value('id') : null,
        ]);
        if ($template) {
            $user->assignRole('Employee');
        }

        return $user;
    }

    /** Present days in November: first $late are late, the rest on time; 624 min = 10.4 h each. */
    private function attendance(User $user, int $present, int $late, int $minutes = 624): void
    {
        for ($d = 1; $d <= $present; $d++) {
            Attendance::create([
                'company_id' => $this->company->id, 'user_id' => $user->id,
                'date' => sprintf('2026-11-%02d', $d),
                'check_in' => $d <= $late ? '09:30:00' : '08:55:00',
                'status' => $d <= $late ? 'late' : 'present',
                'working_minutes' => $minutes,
            ]);
        }
    }

    private function report(User $user, string $date, array $data): void
    {
        KpiDailyReport::create([
            'company_id' => $this->company->id, 'user_id' => $user->id,
            'kpi_template_id' => $user->kpi_template_id, 'date' => $date, 'data' => $data,
        ]);
    }

    public function test_telesales_kpi_matches_the_sheet(): void
    {
        // Hasibul Hasan Ayon: 30 scheduled, 27 present, 12 late, 10.4 h/day, 3 report days.
        $emp = $this->makeUser('Hasibul Hasan Ayon', 'ayon@test.com', 'telesales');
        $this->attendance($emp, 27, 12);
        $this->report($emp, '2026-11-27', ['calls' => 103, 'pickups' => 47, 'orders' => 6, 'upsell' => 2800, 'sales' => 7300]);
        $this->report($emp, '2026-11-28', ['calls' => 131, 'pickups' => 34, 'orders' => 6, 'upsell' => 950, 'sales' => 7100]);
        $this->report($emp, '2026-11-29', ['calls' => 123, 'pickups' => 26, 'orders' => 2, 'upsell' => 1000, 'sales' => 3000]);

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);

        $this->assertSame(30, $r['attendance']['scheduled_days']);
        $this->assertEquals(85.9, $r['attendance']['score']);   // sheet: 85.9
        $this->assertEquals(62.3, $r['performance']['score']);  // sheet: 62.3
        $this->assertEquals(67.0, $r['final']);                 // sheet: 67
        $this->assertSame('Needs improvement', $r['grade']);
        $this->assertEquals(119.0, $r['performance']['metrics'][0]['actual']); // avg calls/day
    }

    public function test_tasks_and_work_updates_are_blended_into_performance(): void
    {
        $emp = $this->makeUser('Hasibul Hasan Ayon', 'ayon@test.com', 'telesales');
        $this->attendance($emp, 27, 12);
        $this->report($emp, '2026-11-27', ['calls' => 103, 'pickups' => 47, 'orders' => 6, 'upsell' => 2800, 'sales' => 7300]);
        $this->report($emp, '2026-11-28', ['calls' => 131, 'pickups' => 34, 'orders' => 6, 'upsell' => 950, 'sales' => 7100]);
        $this->report($emp, '2026-11-29', ['calls' => 123, 'pickups' => 26, 'orders' => 2, 'upsell' => 1000, 'sales' => 3000]);

        $base = ['company_id' => $this->company->id, 'assigned_to' => $emp->id, 'created_by' => $this->admin->id, 'title' => 'T', 'source' => 'assigned'];
        // Done on time, rated 4.
        Task::create($base + ['due_date' => '2026-11-20', 'status' => 'reviewed', 'submitted_at' => '2026-11-19 10:00:00', 'rating' => 4, 'reviewed_at' => '2026-11-21 10:00:00']);
        // Overdue, never submitted.
        Task::create($base + ['due_date' => '2026-11-25']);
        // Self-added task is ignored completely.
        Task::create(['source' => 'self', 'due_date' => '2026-11-10', 'status' => 'reviewed', 'submitted_at' => '2026-11-01', 'rating' => 5] + $base);
        foreach (range(1, 5) as $d) {
            WorkUpdate::create(['company_id' => $this->company->id, 'user_id' => $emp->id, 'date' => sprintf('2026-11-%02d', $d), 'content' => 'work']);
        }

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);

        // completion 1/2 -> 16.7/30, on time 1/1 -> 25/25, rating 4/5 -> 20/25, updates 5/27 -> 4.1/20
        $this->assertEquals(65.8, $r['tasks']['score']);
        $this->assertSame(2, $r['tasks']['counts']['assigned']);
        $this->assertSame(1, $r['tasks']['counts']['overdue']);
        $this->assertEquals(62.3, $r['performance']['role_score']);   // sheet number unchanged
        $this->assertEquals(63.2, $r['performance']['score']);        // 62.3*75% + 65.8*25%
        $this->assertEquals(67.7, $r['final']);                       // 85.9*20% + 63.2*80%
    }

    public function test_employee_without_kpi_role_is_scored_from_tasks(): void
    {
        $emp = $this->makeUser('No Role', 'norole@test.com');
        $emp->assignRole('Employee');
        $this->attendance($emp, 20, 0);
        Task::create([
            'company_id' => $this->company->id, 'assigned_to' => $emp->id, 'created_by' => $this->admin->id,
            'title' => 'T', 'source' => 'assigned', 'due_date' => '2026-11-10', 'status' => 'submitted', 'submitted_at' => '2026-11-09',
        ]);

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);

        $this->assertNull($r['performance']['role_score']);
        $this->assertNotNull($r['tasks']['score']);
        $this->assertEquals($r['tasks']['score'], $r['performance']['score']);
        $this->assertNotNull($r['final']);
    }

    public function test_manager_assessment_uses_ratings(): void
    {
        // Rizbi Hasan: all five ratings = 3 -> performance 60.
        $emp = $this->makeUser('Rizbi Hasan', 'rizbi@test.com', 'manager_assessment');
        $this->attendance($emp, 26, 25);

        $before = $this->kpi->evaluate($emp->fresh(), $this->november);
        $this->assertNull($before['performance']['score']);
        $this->assertSame('awaiting_rating', $before['performance']['status']);

        $this->actingAs($this->admin)->post(route('kpi.review', $emp), [
            'month' => '2026-11',
            'ratings' => ['quality' => 3, 'ownership' => 3, 'speed' => 3, 'reporting' => 3, 'problem_solving' => 3],
            'note' => 'Rated by HR',
            'on_leave' => false,
        ])->assertSessionHasNoErrors();

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);
        $this->assertEquals(60.0, $r['performance']['score']);  // sheet: 60
        $this->assertSame('Rated by HR', $r['note']);
    }

    public function test_less_than_minimum_report_days_gives_no_performance_score(): void
    {
        $emp = $this->makeUser('New Seller', 'new@test.com', 'telesales');
        $this->attendance($emp, 5, 0);
        $this->report($emp, '2026-11-02', ['calls' => 100, 'pickups' => 60, 'orders' => 10, 'upsell' => 0, 'sales' => 15000]);

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);

        $this->assertNull($r['performance']['score']);
        $this->assertSame('not_enough_days', $r['performance']['status']);
        $this->assertNull($r['final']);
    }

    public function test_ranking_puts_on_leave_last(): void
    {
        $a = $this->makeUser('A', 'a@test.com', 'manager_assessment');
        $b = $this->makeUser('B', 'b@test.com', 'manager_assessment');
        $c = $this->makeUser('C', 'c@test.com', 'manager_assessment');
        foreach ([[$a, 5], [$b, 3], [$c, 5]] as [$u, $score]) {
            $this->attendance($u, 28, 0);
            KpiMonthlyReview::create([
                'company_id' => $this->company->id, 'user_id' => $u->id, 'month' => '2026-11',
                'ratings' => array_fill_keys(['quality', 'ownership', 'speed', 'reporting', 'problem_solving'], $score),
                'on_leave' => $u->is($c),
            ]);
        }

        $rows = $this->kpi->companyReport($this->company->id, $this->november);

        $this->assertSame(['A', 'B', 'C'], $rows->pluck('user.name')->all());
        $this->assertSame([1, 2, 'On leave'], $rows->pluck('rank')->all());
    }

    public function test_employee_sees_only_own_kpi_and_cannot_open_admin_pages(): void
    {
        $me = $this->makeUser('Me', 'me@test.com', 'telesales');
        $other = $this->makeUser('Other', 'other@test.com', 'telesales');
        $this->report($other, '2026-12-09', ['calls' => 1, 'pickups' => 1, 'orders' => 1, 'upsell' => 0, 'sales' => 1]);
        $othersReport = KpiDailyReport::where('user_id', $other->id)->first();

        $this->actingAs($me)->get(route('my-kpi'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('Employee/Kpi/Index')
                ->where('kpi.user.id', $me->id)
                ->has('reports', 0));

        $this->actingAs($me)->get(route('kpi.index'))->assertForbidden();
        $this->actingAs($me)->get(route('kpi.show', $other))->assertForbidden();
        $this->actingAs($me)->get(route('kpi.settings'))->assertForbidden();
        $this->actingAs($me)->delete(route('my-kpi.reports.destroy', $othersReport))->assertForbidden();
    }

    public function test_employee_submits_daily_report_and_it_updates_on_same_date(): void
    {
        $me = $this->makeUser('Me', 'me@test.com', 'telesales');

        $payload = ['date' => '2026-12-10', 'data' => ['calls' => 50, 'pickups' => 20, 'orders' => 3, 'upsell' => 0, 'sales' => 4500]];
        $this->actingAs($me)->post(route('my-kpi.reports.store'), $payload)->assertSessionHasNoErrors();
        $payload['data']['calls'] = 80;
        $this->actingAs($me)->post(route('my-kpi.reports.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame(1, KpiDailyReport::where('user_id', $me->id)->count());
        $this->assertEquals(80, KpiDailyReport::where('user_id', $me->id)->first()->data['calls']);

        // Too far back is rejected.
        $this->actingAs($me)->post(route('my-kpi.reports.store'), ['date' => '2026-11-01'] + $payload)
            ->assertSessionHasErrors('date');
    }

    public function test_admin_can_change_targets(): void
    {
        $emp = $this->makeUser('Ayon', 'ayon@test.com', 'telesales');
        $this->attendance($emp, 27, 12);
        foreach (['2026-11-27', '2026-11-28', '2026-11-29'] as $d) {
            $this->report($emp, $d, ['calls' => 119, 'pickups' => 0, 'orders' => 0, 'upsell' => 0, 'sales' => 0]);
        }

        $settings = $this->kpi->settings($this->company->id)->rules;
        $templates = $this->kpi->templates($this->company->id)->map(fn ($t) => [
            'id' => $t->id,
            'metrics' => collect($t->metrics)->map(fn ($m) => ['target' => $m['target'], 'points' => $m['points']])->all(),
        ])->all();
        $telesalesIdx = collect($templates)->search(fn ($t) => $t['id'] === $emp->kpi_template_id);
        $templates[$telesalesIdx]['metrics'][0]['target'] = 200; // avg calls target 100 -> 200

        $this->actingAs($this->admin)->put(route('kpi.settings.update'), [
            'rules' => [
                'attendance' => collect($settings['attendance'])->map(fn ($m) => ['target' => $m['target'], 'points' => $m['points']])->all(),
                'weights' => $settings['weights'],
                'min_work_days' => 3,
                'grades' => $settings['grades'],
                'weekly_off' => [],
                'tasks' => [
                    'share' => 25,
                    'metrics' => collect($settings['tasks']['metrics'])->map(fn ($m) => ['target' => $m['target'], 'points' => $m['points']])->all(),
                ],
            ],
            'templates' => $templates,
        ])->assertSessionHasNoErrors();

        $r = $this->kpi->evaluate($emp->fresh(), $this->november);
        $this->assertEquals(11.9, $r['performance']['metrics'][0]['earned']); // 119/200*20
    }
}
