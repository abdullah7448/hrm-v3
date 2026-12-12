<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\WebApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
