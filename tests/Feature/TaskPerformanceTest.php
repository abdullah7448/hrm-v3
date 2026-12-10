<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use App\Services\PerformanceScoreService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Company Admin', 'Employee'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        $this->company = Company::create(['name' => 'Co', 'email' => 'co@test.com', 'status' => 'active']);

        $this->admin = User::create([
            'company_id' => $this->company->id, 'name' => 'Boss', 'email' => 'boss@test.com',
            'password' => bcrypt('password'), 'is_active' => true, 'employment_status' => 'active',
        ]);
        $this->admin->assignRole('Company Admin');

        $this->employee = User::create([
            'company_id' => $this->company->id, 'name' => 'Emp', 'email' => 'emp@test.com',
            'password' => bcrypt('password'), 'is_active' => true, 'employment_status' => 'active',
        ]);
        $this->employee->assignRole('Employee');
    }

    private function task(array $attrs = []): Task
    {
        return Task::create($attrs + [
            'company_id' => $this->company->id,
            'assigned_to' => $this->employee->id,
            'created_by' => $this->admin->id,
            'title' => 'T',
            'source' => 'assigned',
            'due_date' => Carbon::today()->subDay(),
        ]);
    }

    public function test_employee_submits_task_and_admin_review_drives_the_score(): void
    {
        $task = $this->task(['due_date' => Carbon::today()]);

        $this->actingAs($this->employee)
            ->post(route('my-tasks.submit', $task), ['submission_note' => 'done'])
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('submitted', $task->status);

        $this->actingAs($this->admin)
            ->post(route('tasks.review', $task), ['rating' => 4])
            ->assertSessionHasNoErrors();

        $score = app(PerformanceScoreService::class)->calculate($this->employee, Carbon::today());

        $this->assertSame(100.0, round($score['factors']['tasks']['percent'], 0) * 1.0);
        $this->assertSame(80, (int) $score['factors']['rating']['percent']);
        $this->assertNotNull($score['total']);
        $this->assertGreaterThan(0, $score['total']);
        $this->assertLessThanOrEqual(100, $score['total']);
    }

    public function test_late_submission_lowers_the_task_factor(): void
    {
        $this->task(['status' => 'submitted', 'submitted_at' => now(), 'due_date' => Carbon::today()->subDay()]);

        $score = app(PerformanceScoreService::class)->calculate($this->employee, Carbon::today());

        // 100% completion * 0.6 + 0% on-time * 0.4
        $this->assertSame(60, (int) $score['factors']['tasks']['percent']);
    }

    public function test_kpis_are_generated_per_employee_from_their_own_tasks(): void
    {
        $other = User::create([
            'company_id' => $this->company->id, 'name' => 'Other', 'email' => 'o2@test.com',
            'password' => bcrypt('password'), 'is_active' => true, 'employment_status' => 'active',
        ]);

        // Employee: one on-time high task done (rated 5) + one overdue open task.
        $this->task(['priority' => 'high', 'status' => 'reviewed', 'submitted_at' => now()->subDays(2), 'due_date' => Carbon::today()->subDay(), 'rating' => 5, 'reviewed_at' => now()]);
        $this->task(['priority' => 'low', 'due_date' => Carbon::today()->subDays(3)]);
        // Other employee has nothing in common with the above.
        $this->task(['assigned_to' => $other->id, 'status' => 'submitted', 'submitted_at' => now(), 'due_date' => Carbon::today()]);

        $svc = app(PerformanceScoreService::class);
        $mine = collect($svc->taskKpis($this->employee, Carbon::today()))->keyBy('key');
        $theirs = collect($svc->taskKpis($other, Carbon::today()))->keyBy('key');

        $this->assertSame(50, (int) $mine['completion_rate']['value']);   // 1 of 2
        $this->assertSame(100, (int) $mine['on_time_rate']['value']);     // the one submitted was on time
        $this->assertSame(75, (int) $mine['weighted_completion']['value']); // 3 of (3+1)
        $this->assertEquals(5.0, $mine['avg_rating']['value']);
        $this->assertSame(1, (int) $mine['overdue_open']['value']);
        $this->assertSame('missed', $mine['completion_rate']['status']);
        $this->assertSame('missed', $mine['overdue_open']['status']);

        $this->assertSame(100, (int) $theirs['completion_rate']['value']);
        $this->assertSame(0, (int) $theirs['overdue_open']['value']);
        $this->assertSame('met', $theirs['overdue_open']['status']);
    }

    public function test_self_added_tasks_do_not_affect_score(): void
    {
        $this->task(['source' => 'self', 'status' => 'submitted', 'submitted_at' => now(), 'rating' => 5, 'reviewed_at' => now()]);

        $score = app(PerformanceScoreService::class)->calculate($this->employee, Carbon::today());

        $this->assertNull($score['factors']['tasks']['score']);
        $this->assertNull($score['factors']['rating']['score']);
    }

    public function test_employee_cannot_touch_someone_elses_task_or_assign_tasks(): void
    {
        $other = User::create([
            'company_id' => $this->company->id, 'name' => 'Other', 'email' => 'o@test.com',
            'password' => bcrypt('password'), 'is_active' => true, 'employment_status' => 'active',
        ]);
        $other->assignRole('Employee');
        $task = $this->task(['assigned_to' => $other->id]);

        $this->actingAs($this->employee)
            ->post(route('my-tasks.submit', $task), ['submission_note' => 'x'])
            ->assertForbidden();

        $this->actingAs($this->employee)->get(route('tasks.index'))->assertForbidden();
        $this->actingAs($this->employee)->get(route('performance.index'))->assertForbidden();
    }

    public function test_daily_updates_feed_the_updates_factor(): void
    {
        WorkUpdate::create([
            'company_id' => $this->company->id, 'user_id' => $this->employee->id,
            'date' => Carbon::today()->toDateString(), 'content' => 'worked',
        ]);

        $score = app(PerformanceScoreService::class)->calculate($this->employee, Carbon::today());

        // Today may be a weekly-off day, in which case there are no working days and the factor is skipped.
        if ($score['factors']['updates']['score'] !== null) {
            $this->assertGreaterThan(0, $score['factors']['updates']['score']);
        }
        $this->assertArrayHasKey('updates', $score['factors']);
    }
}
