<?php

namespace Tests\Feature;

use App\Models\BiometricLog;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regression tests for the security review fixes (tenant isolation, funnel session,
 * private documents, default passwords, XSS, SSRF, frozen API tokens).
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Company $companyA;
    protected Company $companyB;
    protected User $adminA;
    protected User $adminB;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Company Admin', 'Employee', 'Candidate'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->companyA = Company::create(['name' => 'Alpha Corp', 'email' => 'alpha@corp.test', 'status' => 'active']);
        $this->companyB = Company::create(['name' => 'Beta Ltd', 'email' => 'beta@ltd.test', 'status' => 'active']);

        $this->adminA = $this->makeUser('admin-a@corp.test', $this->companyA, 'Company Admin');
        $this->adminB = $this->makeUser('admin-b@ltd.test', $this->companyB, 'Company Admin');
        $this->superAdmin = $this->makeUser('root@hrm.test', null, 'Super Admin');
    }

    protected function makeUser(string $email, ?Company $company, string $role, array $extra = []): User
    {
        $user = User::create(array_merge([
            'company_id' => $company?->id,
            'name' => ucfirst(strtok($email, '@')),
            'email' => $email,
            'password' => Hash::make('Secret#12345'),
            'is_active' => true,
            'employment_status' => 'active',
        ], $extra));
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);

        return $user;
    }

    public function test_known_email_does_not_open_someone_elses_application(): void
    {
        Position::create(['company_id' => $this->companyA->id, 'title' => 'Web Developer', 'is_active' => true]);
        $victim = Candidate::create([
            'company_id' => $this->companyA->id, 'name' => 'Victim', 'email' => 'victim@mail.test',
            'phone' => '01711111111', 'position' => 'Web Developer', 'status' => 'Applied',
            'nid_path' => 'documents/nids/secret.pdf',
        ]);

        $this->post('/apply/alpha-corp', [
            'name' => 'Attacker', 'email' => 'victim@mail.test', 'phone' => '01700000000', 'position' => 'Web Developer',
        ])->assertSessionHasErrors('email');

        $this->assertNull(session('candidate_id'));
        $this->get('/apply/success')->assertRedirect();

        // The real candidate's own status page shows no contact details or document paths.
        $this->withSession(['candidate_id' => $victim->id])->get('/apply/success')
            ->assertInertia(fn ($page) => $page->component('Funnel/Success')
                ->where('candidate.name', 'Victim')
                ->missing('candidate.phone')
                ->missing('candidate.nid_path'));
    }

    public function test_funnel_steps_require_a_session_and_documents_are_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->post('/apply/iq/process', ['answers' => ['1' => 'x']])->assertRedirect();
        $this->assertDatabaseCount('candidate_assessments', 0);

        $candidate = Candidate::create([
            'company_id' => $this->companyA->id, 'name' => 'Cand', 'email' => 'cand@mail.test',
            'phone' => '01722222222', 'position' => 'Dev', 'status' => 'Applied',
        ]);

        $this->withSession(['candidate_id' => $candidate->id])->post('/apply/documents/process', [
            'nid' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('candidate.rules'));

        $path = $candidate->fresh()->nid_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        // Own company admin can download, the other company's admin cannot.
        $this->actingAs($this->adminA)->get(route('documents.candidate', [$candidate->id, 'nid']))->assertOk();
        $this->actingAs($this->adminB)->get(route('documents.candidate', [$candidate->id, 'nid']))->assertForbidden();
    }

    public function test_approving_a_candidate_never_takes_over_an_existing_account(): void
    {
        $existing = $this->makeUser('taken@ltd.test', $this->companyB, 'Employee');
        $candidate = Candidate::create([
            'company_id' => $this->companyA->id, 'name' => 'Imposter', 'email' => 'taken@ltd.test',
            'phone' => '01733333333', 'position' => 'Dev', 'status' => 'Applied',
        ]);

        $this->actingAs($this->adminA)->post(route('applications.approve', $candidate->id))
            ->assertSessionHas('error');

        $existing->refresh();
        $this->assertSame($this->companyB->id, (int) $existing->company_id);
        $this->assertTrue(Hash::check('Secret#12345', $existing->password));
        $this->assertNotSame('Approved', $candidate->fresh()->status);

        // A fresh email creates a new employee with a random (not "password123") password.
        $fresh = Candidate::create([
            'company_id' => $this->companyA->id, 'name' => 'New Hire', 'email' => 'newhire@mail.test',
            'phone' => '01744444444', 'position' => 'Dev', 'status' => 'Applied',
        ]);
        $this->actingAs($this->adminA)->post(route('applications.approve', $fresh->id))->assertSessionHas('success');

        $employee = User::where('email', 'newhire@mail.test')->firstOrFail();
        $this->assertSame($this->companyA->id, (int) $employee->company_id);
        $this->assertFalse(Hash::check('password123', $employee->password));
    }

    public function test_company_admin_cannot_mail_or_read_documents_of_another_company(): void
    {
        Mail::fake();
        $employeeB = $this->makeUser('emp-b@ltd.test', $this->companyB, 'Employee', ['nid_path' => 'employee_files/nids/b.pdf']);

        $this->actingAs($this->adminA)->post(route('employees.send-mail', $employeeB->id))->assertNotFound();
        Mail::assertNothingSent();

        $this->actingAs($this->adminA)->get(route('documents.employee', [$employeeB->id, 'nid']))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('documents.employee', [$employeeB->id, 'not-a-field']))->assertNotFound();
    }

    public function test_department_parent_must_belong_to_the_same_company(): void
    {
        $deptB = Department::create(['company_id' => $this->companyB->id, 'name' => 'Ops']);

        $this->actingAs($this->adminA)->post(route('departments.store'), [
            'name' => 'Sales', 'parent_id' => $deptB->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_frozen_user_is_logged_out(): void
    {
        $this->adminA->update(['is_active' => false]);

        $this->actingAs($this->adminA)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_removed_api_and_integrations_are_gone(): void
    {
        $this->getJson('/api/admin/departments')->assertNotFound();
        $this->getJson('/api/web-app/employees')->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('web-applications.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('biometric.telegram.settings'));
    }

    public function test_question_html_is_sanitized(): void
    {
        $this->actingAs($this->adminA)->post(route('questions.store'), [
            'category' => 'iq',
            'type' => 'mcq',
            'question_text' => '<b class="text-red-500">2+2?</b><script>alert(1)</script><img src=x onerror="alert(2)">',
            'options' => ['<i>4</i>', '<a href="javascript:alert(3)">5</a>'],
        ])->assertRedirect();

        $question = Question::latest('id')->firstOrFail();
        $this->assertStringContainsString('<b class="text-red-500">2+2?</b>', $question->question_text);
        $this->assertStringNotContainsString('<script', $question->question_text);
        $this->assertStringNotContainsString('onerror', $question->question_text);
        $this->assertStringNotContainsString('javascript:', (string) json_encode($question->options));
    }

    public function test_unassigned_biometric_logs_are_super_admin_only(): void
    {
        $log = BiometricLog::create([
            'company_id' => null, 'cloud_id' => 'UNKNOWN-1', 'enroll_id' => '42',
            'punch_time' => now(), 'status' => 'unmatched_device', 'raw_payload' => '{}',
        ]);

        $this->actingAs($this->adminA)->delete(route('biometric.logs.destroy', $log->id))->assertForbidden();
        $this->actingAs($this->adminA)->delete(route('biometric.logs.clear'))->assertRedirect();
        $this->assertDatabaseHas('biometric_logs', ['id' => $log->id]);

        $this->actingAs($this->superAdmin)->delete(route('biometric.logs.destroy', $log->id))->assertRedirect();
        $this->assertDatabaseMissing('biometric_logs', ['id' => $log->id]);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
