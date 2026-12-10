<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicMonthPayrollTest extends TestCase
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
            'email' => 'master@hrm.test',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_payroll_auto_calculates_exact_days_for_28_29_30_and_31_day_months(): void
    {
        $company = Company::create(['name' => 'BuzzBlu', 'email' => 'buzz@test.com', 'status' => 'active']);
        $employee = User::create([
            'company_id' => $company->id,
            'name' => 'Nadia Islam',
            'email' => 'nadia@test.com',
            'emp_id' => 'EMP-501',
            'basic_salary' => 28000,
            'shift_type' => 'morning',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $employee->assignRole('Employee');

        // Full attendance for Feb 2026 (28 days) -> exact 100% basic salary (28000) & full bonus (2000)
        for ($d = 1; $d <= 28; $d++) {
            Attendance::create([
                'company_id' => $company->id,
                'user_id' => $employee->id,
                'date' => sprintf('2026-02-%02d', $d),
                'check_in' => '09:00:00',
                'status' => 'present',
            ]);
        }

        // Full attendance for Apr 2026 (30 days) -> exact 100% basic salary (28000)
        for ($d = 1; $d <= 30; $d++) {
            Attendance::create([
                'company_id' => $company->id,
                'user_id' => $employee->id,
                'date' => sprintf('2026-04-%02d', $d),
                'check_in' => '09:00:00',
                'status' => 'present',
            ]);
        }

        // Full attendance for Jan 2026 (31 days) -> exact 100% basic salary (28000, never overpaid)
        for ($d = 1; $d <= 31; $d++) {
            Attendance::create([
                'company_id' => $company->id,
                'user_id' => $employee->id,
                'date' => sprintf('2026-01-%02d', $d),
                'check_in' => '09:00:00',
                'status' => 'present',
            ]);
        }

        // 1. Feb 2026 (28 days)
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('employees.show', ['id' => $employee->id, 'month_year' => '2026-02']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payroll.day_count', 28)
                ->where('payroll.active_days', 28)
                ->where('payroll.received_basic_salary', 28000)
                ->where('payroll.attendance_bonus', 2000)
            );

        // 2. Leap Feb 2028 (29 days)
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('employees.show', ['id' => $employee->id, 'month_year' => '2028-02']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payroll.day_count', 29)
            );

        // 3. Apr 2026 (30 days)
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('employees.show', ['id' => $employee->id, 'month_year' => '2026-04']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payroll.day_count', 30)
                ->where('payroll.active_days', 30)
                ->where('payroll.received_basic_salary', 28000)
                ->where('payroll.attendance_bonus', 2000)
            );

        // 4. Jan 2026 (31 days)
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('employees.show', ['id' => $employee->id, 'month_year' => '2026-01']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('payroll.day_count', 31)
                ->where('payroll.active_days', 31)
                ->where('payroll.received_basic_salary', 28000)
                ->where('payroll.attendance_bonus', 2000)
            );
    }
}
