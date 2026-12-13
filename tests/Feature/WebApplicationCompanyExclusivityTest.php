<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\WebApplication;
use App\Models\WebApplicationSyncLog;
use App\Services\EmployeeWebAppSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebApplicationCompanyExclusivityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Company Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);

        $this->superAdmin = User::create([
            'name' => 'Master Admin',
            'email' => 'master@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_web_application_assigned_to_one_company_is_hidden_and_blocked_for_other_companies(): void
    {
        $companyA = Company::create(['name' => 'Company A', 'email' => 'comp-a@example.com', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'email' => 'comp-b@example.com', 'status' => 'active']);

        $appA = WebApplication::create([
            'name' => 'App Exclusive A',
            'slug' => 'app-exclusive-a',
            'api_key' => 'hrm_key_a_1234567890',
            'http_method' => 'POST',
            'auth_type' => 'bearer',
            'is_active' => true,
        ]);

        $appFree = WebApplication::create([
            'name' => 'App Free',
            'slug' => 'app-free',
            'api_key' => 'hrm_key_free_1234567890',
            'http_method' => 'POST',
            'auth_type' => 'bearer',
            'is_active' => true,
        ]);

        // Assign App A to Company A
        $companyA->webApplications()->sync([$appA->id]);

        // 1. /companies/create must show ONLY App Free (NOT App A)
        $this->actingAs($this->superAdmin)
            ->get('/companies/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Companies/Create')
                ->has('webApplications', 1)
                ->where('webApplications.0.id', $appFree->id)
            );

        // 2. Company B edit must show ONLY App Free (NOT App A)
        $this->actingAs($this->superAdmin)
            ->get("/companies/{$companyB->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Companies/Edit')
                ->has('webApplications', 1)
                ->where('webApplications.0.id', $appFree->id)
            );

        // 3. Company A edit must show BOTH App A (its own) and App Free
        $this->actingAs($this->superAdmin)
            ->get("/companies/{$companyA->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Companies/Edit')
                ->has('webApplications', 2)
            );

        // 4. Attempting to link App A to Company B via PUT must fail validation
        $this->actingAs($this->superAdmin)
            ->put("/companies/{$companyB->id}", [
                'name' => 'Company B',
                'email' => 'comp-b@example.com',
                'status' => 'active',
                'web_application_ids' => [$appA->id],
            ])
            ->assertSessionHasErrors('web_application_ids');

        $this->assertCount(0, $companyB->fresh()->webApplications);

        // 5. Attempting to create a new Company C with App A must fail validation
        $this->actingAs($this->superAdmin)
            ->post('/companies', [
                'name' => 'Company C',
                'email' => 'comp-c@example.com',
                'web_application_ids' => [$appA->id],
            ])
            ->assertSessionHasErrors('web_application_ids');

        $this->assertNull(Company::where('email', 'comp-c@example.com')->first());

        // 6. When Super Admin manages Company B, /web-applications must hide App A and block editing App A
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $companyB->id])
            ->get('/web-applications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/WebApplications/Index')
                ->has('webApplications', 0)
            );

        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $companyB->id])
            ->get("/web-applications/{$appA->id}/edit")
            ->assertStatus(403);

        // 7. When unticked from Company A, App A becomes available for Company B
        $this->actingAs($this->superAdmin)
            ->put("/companies/{$companyA->id}", [
                'name' => 'Company A',
                'email' => 'comp-a@example.com',
                'status' => 'active',
                'web_application_ids' => [],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->superAdmin)
            ->put("/companies/{$companyB->id}", [
                'name' => 'Company B',
                'email' => 'comp-b@example.com',
                'status' => 'active',
                'web_application_ids' => [$appA->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame([$appA->id], $companyB->fresh()->webApplications->pluck('id')->all());
    }

    public function test_employee_credentials_password_hash_and_password_changes_sync_to_connected_web_app(): void
    {
        $company = Company::create(['name' => 'Hedaaya', 'email' => 'hedaaya@example.com', 'status' => 'active']);
        $webApp = WebApplication::create([
            'name' => 'Telesales CDP',
            'slug' => 'telesales-cdp',
            'webhook_url' => 'https://telesales.example.test/api/hrm/employees/sync',
            'api_key' => 'hrm_key_telesales_123456',
            'http_method' => 'POST',
            'auth_type' => 'bearer',
            'is_active' => true,
            'sync_on_create' => true,
            'sync_on_update' => true,
            'sync_on_delete' => true,
        ]);
        $company->webApplications()->sync([$webApp->id]);

        $sentPayloads = [];
        Http::fake(function ($request) use (&$sentPayloads) {
            $sentPayloads[] = $request->data();
            return Http::response(['status' => true, 'message' => 'Synced'], 200);
        });

        $employee = User::create([
            'company_id' => $company->id,
            'emp_id' => 'EMP-501',
            'name' => 'Karim Ahmed',
            'email' => 'karim@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $employee->assignRole('Employee');

        // 1. employee.created must include email, password, and matching bcrypt password_hash
        app(EmployeeWebAppSyncService::class)->syncEmployeeCreated($employee->fresh(), 'password123');

        $this->assertCount(1, $sentPayloads);
        $createdPayload = $sentPayloads[0];
        $this->assertSame('employee.created', $createdPayload['event']);
        $this->assertSame('karim@example.com', $createdPayload['employee']['email']);
        $this->assertSame('password123', $createdPayload['employee']['password']);
        $this->assertTrue(Hash::check('password123', $createdPayload['employee']['password_hash']));

        // Plaintext password must be redacted in DB sync logs
        $log = WebApplicationSyncLog::latest('id')->first();
        $logged = json_decode($log->request_payload, true);
        $this->assertSame('***REDACTED***', $logged['employee']['password']);
        $this->assertNotEmpty($logged['employee']['password_hash']);

        // 2. Password update via PUT /password must sync new password & new hash immediately
        $this->actingAs($employee)->put('/password', [
            'current_password' => 'password123',
            'password' => 'NewSecret@2026',
            'password_confirmation' => 'NewSecret@2026',
        ])->assertRedirect();

        $this->assertCount(2, $sentPayloads);
        $updatedPayload = $sentPayloads[1];
        $this->assertSame('employee.updated', $updatedPayload['event']);
        $this->assertSame('karim@example.com', $updatedPayload['employee']['email']);
        $this->assertSame('NewSecret@2026', $updatedPayload['employee']['password']);
        $this->assertTrue(Hash::check('NewSecret@2026', $updatedPayload['employee']['password_hash']));

        // 3. Bulk sync must include email + password_hash for all existing employees
        app(EmployeeWebAppSyncService::class)->syncCompanyEmployees($company);
        $this->assertCount(3, $sentPayloads);
        $bulkPayload = $sentPayloads[2];
        $this->assertSame('employees.bulk_sync', $bulkPayload['event']);
        $this->assertSame('karim@example.com', $bulkPayload['employees'][0]['email']);
        $this->assertTrue(Hash::check('NewSecret@2026', $bulkPayload['employees'][0]['password_hash']));
    }
}
