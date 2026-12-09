<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\WebApplication;
use App\Models\WebApplicationSyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebApplicationSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Company Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Master Admin',
            'email' => 'super@hrm.test',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_company_scoped_push_sync_and_pull_api_isolation(): void
    {
        Http::fake([
            'https://crm.example.test/*' => Http::response(['ok' => true], 200),
            'https://erp.example.test/*' => Http::response(['ok' => true], 200),
        ]);

        // 1. Register two external Web Applications
        $this->actingAs($this->superAdmin)->post(route('web-applications.store'), [
            'name' => 'CRM App',
            'app_url' => 'https://crm.example.test',
            'webhook_url' => 'https://crm.example.test/api/employees/sync',
            'http_method' => 'POST',
            'api_key' => 'crm_key_123456',
            'api_secret' => 'crm_secret_xyz',
            'auth_type' => 'bearer',
            'auth_header_name' => 'X-API-KEY',
            'timeout_seconds' => 10,
            'sync_on_create' => true,
            'sync_on_update' => true,
            'sync_on_delete' => true,
            'is_active' => true,
        ])->assertRedirect(route('web-applications.index'));

        $this->actingAs($this->superAdmin)->post(route('web-applications.store'), [
            'name' => 'ERP App',
            'app_url' => 'https://erp.example.test',
            'webhook_url' => 'https://erp.example.test/api/employees/sync',
            'http_method' => 'PUT',
            'api_key' => 'erp_key_987654',
            'auth_type' => 'x_api_key',
            'auth_header_name' => 'X-ERP-TOKEN',
            'timeout_seconds' => 10,
            'sync_on_create' => true,
            'sync_on_update' => true,
            'sync_on_delete' => true,
            'is_active' => true,
        ])->assertRedirect(route('web-applications.index'));

        $crm = WebApplication::where('name', 'CRM App')->firstOrFail();
        $erp = WebApplication::where('name', 'ERP App')->firstOrFail();

        // 2. Create Company A linked ONLY to CRM, and Company B linked ONLY to ERP
        $this->actingAs($this->superAdmin)->post(route('companies.store'), [
            'name' => 'Alpha Corp',
            'email' => 'alpha@corp.test',
            'phone' => '01700000001',
            'web_application_ids' => [$crm->id],
        ])->assertRedirect(route('companies.index'));

        $this->actingAs($this->superAdmin)->post(route('companies.store'), [
            'name' => 'Beta Ltd',
            'email' => 'beta@ltd.test',
            'phone' => '01700000002',
            'web_application_ids' => [$erp->id],
        ])->assertRedirect(route('companies.index'));

        $alpha = Company::where('name', 'Alpha Corp')->firstOrFail();
        $beta = Company::where('name', 'Beta Ltd')->firstOrFail();

        // 3. Create Employee under Alpha Corp -> ONLY CRM receives webhook
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $alpha->id])
            ->post(route('employees.store'), [
                'name' => 'Alice Dev',
                'email' => 'alice@alpha.test',
                'emp_id' => 'ALP-001',
                'phone' => '01711111111',
                'designation' => 'Engineer',
                'department' => 'Tech',
                'basic_salary' => 45000,
                'shift_type' => 'morning',
                'is_active' => 1,
            ])->assertRedirect(route('employees.index'));

        $alice = User::where('email', 'alice@alpha.test')->firstOrFail();

        Http::assertSent(function ($request) use ($alpha) {
            return $request->url() === 'https://crm.example.test/api/employees/sync'
                && $request->hasHeader('Authorization', 'Bearer crm_key_123456')
                && $request->hasHeader('X-HRM-Signature')
                && ($request['event'] ?? null) === 'employee.created'
                && ($request['company']['id'] ?? null) === $alpha->id
                && ($request['employee']['email'] ?? null) === 'alice@alpha.test';
        });

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'erp.example.test')
            && ($request['event'] ?? null) === 'employee.created');

        Http::assertSent(fn ($request) => $request->url() === 'https://crm.example.test/api/employees/sync'
            && ($request['event'] ?? null) === 'company.created'
            && ($request['admin_user']['email'] ?? null) === 'alpha@corp.test');

        // 4. Edit Employee under Alpha Corp -> ONLY CRM receives employee.updated
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $alpha->id])
            ->put(route('employees.update', $alice->id), [
                'name' => 'Alice Senior Dev',
                'email' => 'alice.senior@alpha.test',
                'emp_id' => 'ALP-001',
                'phone' => '01711111111',
                'designation' => 'Senior Engineer',
                'department' => 'Tech',
                'basic_salary' => 60000,
                'shift_type' => 'morning',
                'is_active' => 1,
            ])->assertRedirect(route('employees.index'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://crm.example.test/api/employees/sync'
                && ($request['event'] ?? null) === 'employee.updated'
                && ($request['employee']['name'] ?? null) === 'Alice Senior Dev'
                && ($request['meta']['email'] ?? null) === 'alice@alpha.test';
        });

        // 5. Pull API Isolation: CRM sees ONLY Alpha's employees, NEVER Beta's or Company Admins
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $beta->id])
            ->post(route('employees.store'), [
                'name' => 'Bob Ops',
                'email' => 'bob@beta.test',
                'emp_id' => 'BET-001',
                'shift_type' => 'evening',
                'is_active' => 1,
            ]);

        $bob = User::where('email', 'bob@beta.test')->firstOrFail();

        $crmPull = $this->getJson('/api/web-app/employees', [
            'Authorization' => 'Bearer crm_key_123456',
        ]);

        $crmPull->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('employees.0.email', 'alice.senior@alpha.test');

        // CRM requesting Beta's company_id must be rejected with 403
        $this->getJson('/api/web-app/employees?company_id=' . $beta->id, [
            'X-API-KEY' => 'crm_key_123456',
        ])->assertForbidden();

        // CRM requesting Bob's employee ID directly must return 404
        $this->getJson('/api/web-app/employees/' . $bob->id, [
            'X-API-KEY' => 'crm_key_123456',
        ])->assertNotFound();

        // ERP sees ONLY Bob
        $this->getJson('/api/web-app/employees', [
            'X-API-KEY' => 'erp_key_987654',
        ])
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('employees.0.email', 'bob@beta.test');

        // 5b. Editing Beta Ltd to newly tick CRM triggers bulk sync of Beta's existing employees to CRM
        $this->actingAs($this->superAdmin)->put(route('companies.update', $beta->id), [
            'name' => 'Beta Ltd',
            'email' => 'beta@ltd.test',
            'phone' => '01700000002',
            'status' => 'active',
            'web_application_ids' => [$erp->id, $crm->id],
            'sync_existing_employees' => true,
        ])->assertRedirect(route('companies.index'));

        Http::assertSent(fn ($r) => $r->url() === 'https://crm.example.test/api/employees/sync'
            && ($r['event'] ?? null) === 'employees.bulk_sync'
            && ($r['company']['id'] ?? null) === $beta->id
            && ($r['count'] ?? 0) === 1
            && ($r['employees'][0]['email'] ?? null) === 'bob@beta.test');

        // 6. Status update (Fire) & Terminate sync to CRM
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $alpha->id])
            ->post(route('employees.update-status', $alice->id), ['status' => 'fired']);

        Http::assertSent(fn ($r) => $r->url() === 'https://crm.example.test/api/employees/sync'
            && ($r['event'] ?? null) === 'employee.status_updated'
            && ($r['employee']['employment_status'] ?? null) === 'fired');

        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $alpha->id])
            ->delete(route('employees.terminate', $alice->id));

        Http::assertSent(fn ($r) => $r->url() === 'https://crm.example.test/api/employees/sync'
            && ($r['event'] ?? null) === 'employee.deleted'
            && ($r['employee']['id'] ?? null) === $alice->id);

        $this->assertGreaterThanOrEqual(4, WebApplicationSyncLog::where('web_application_id', $crm->id)->count());
    }
}
