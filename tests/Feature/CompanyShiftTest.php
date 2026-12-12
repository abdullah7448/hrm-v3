<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\Company;
use App\Models\Shift;
use App\Models\User;
use App\Services\BiometricAttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyShiftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Company Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    }

    public function test_company_admin_can_crud_shifts_and_cannot_touch_other_company_shifts(): void
    {
        $companyA = Company::create(['name' => 'Company A', 'email' => 'a@example.com', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'email' => 'b@example.com', 'status' => 'active']);

        $adminA = User::create([
            'company_id' => $companyA->id,
            'name' => 'Admin A',
            'email' => 'admin-a@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $adminA->assignRole('Company Admin');

        $otherShift = Shift::create([
            'company_id' => $companyB->id,
            'name' => 'Other Shift',
            'in_time' => '08:00:00',
            'out_time' => '17:00:00',
            'grace_minutes' => 5,
            'is_active' => true,
        ]);

        // Create shift for Company A
        $this->actingAs($adminA)->post('/shifts', [
            'name' => 'Sales Day Shift',
            'in_time' => '10:00',
            'out_time' => '19:00',
            'grace_minutes' => 15,
            'description' => 'Sales floor timing',
        ])->assertRedirect();

        $shift = Shift::where('company_id', $companyA->id)->where('name', 'Sales Day Shift')->first();
        $this->assertNotNull($shift);
        $this->assertSame('10:00:00', $shift->in_time);
        $this->assertSame('19:00:00', $shift->out_time);
        $this->assertSame(15, $shift->grace_minutes);

        // Update shift
        $this->actingAs($adminA)->put("/shifts/{$shift->id}", [
            'name' => 'Sales Main Shift',
            'in_time' => '10:30',
            'out_time' => '19:30',
            'grace_minutes' => 12,
        ])->assertRedirect();

        $shift->refresh();
        $this->assertSame('Sales Main Shift', $shift->name);
        $this->assertSame('10:30:00', $shift->in_time);
        $this->assertSame(12, $shift->grace_minutes);

        // Toggle active
        $this->actingAs($adminA)->patch("/shifts/{$shift->id}/toggle")->assertRedirect();
        $this->assertFalse($shift->fresh()->is_active);

        // Cross-company protection
        $this->actingAs($adminA)->put("/shifts/{$otherShift->id}", [
            'name' => 'Hacked',
            'in_time' => '09:00',
            'out_time' => '18:00',
            'grace_minutes' => 10,
        ])->assertStatus(403);

        $this->actingAs($adminA)->delete("/shifts/{$otherShift->id}")->assertStatus(403);

        // Delete own shift
        $this->actingAs($adminA)->delete("/shifts/{$shift->id}")->assertRedirect();
        $this->assertNull(Shift::find($shift->id));
    }

    public function test_custom_shift_controls_present_late_early_out_overtime_and_overnight(): void
    {
        $company = Company::create(['name' => 'Buzzblu Hub', 'email' => 'hub@example.com', 'status' => 'active']);

        $customShift = Shift::create([
            'company_id' => $company->id,
            'name' => 'Mid Shift',
            'in_time' => '10:00:00',
            'out_time' => '19:00:00',
            'grace_minutes' => 15,
            'is_active' => true,
        ]);

        $employee = User::create([
            'company_id' => $company->id,
            'emp_id' => 'EMP-100',
            'name' => 'Test Staff',
            'email' => 'staff@example.com',
            'password' => bcrypt('password'),
            'tipsoi_identifier' => '9901',
            'shift_id' => $customShift->id,
            'shift_type' => 'morning',
            'is_active' => true,
        ]);
        $employee->assignRole('Employee');

        $device = BiometricDevice::create([
            'company_id' => $company->id,
            'name' => 'Hub Scanner',
            'cloud_id' => 'P4060645',
            'is_active' => true,
        ]);

        $service = app(BiometricAttendanceService::class);

        // Day 1: 10:12 AM check-in is within 15m grace -> PRESENT; 18:15 check-out -> 45m Early Out
        $service->handlePunchRecords([
            'cloudid' => 'P4060645',
            'record' => [
                ['enrollid' => '9901', 'time' => '2026-12-10 10:12:00', 'mode' => 'fingerprint'],
                ['enrollid' => '9901', 'time' => '2026-12-10 18:15:00', 'mode' => 'fingerprint'],
            ],
        ]);

        $day1 = Attendance::where('user_id', $employee->id)->where('date', '2026-12-10')->first();
        $this->assertNotNull($day1);
        $this->assertSame('present', $day1->status);

        $eval1 = Shift::evaluateAttendance($employee->resolveShiftSchedule(), '2026-12-10', $day1->check_in, $day1->check_out);
        $this->assertSame(0, $eval1['late_minutes']);
        $this->assertSame('early_out', $eval1['out_status']);
        $this->assertSame(45, $eval1['early_out_minutes']);
        $this->assertSame(0, $eval1['overtime_minutes']);

        // Day 2: 10:16 AM check-in exceeds 15m grace -> LATE; 19:40 check-out -> 40m Overtime
        $service->handlePunchRecords([
            'cloudid' => 'P4060645',
            'record' => [
                ['enrollid' => '9901', 'time' => '2026-12-11 10:16:00', 'mode' => 'fingerprint'],
                ['enrollid' => '9901', 'time' => '2026-12-11 19:40:00', 'mode' => 'fingerprint'],
            ],
        ]);

        $day2 = Attendance::where('user_id', $employee->id)->where('date', '2026-12-11')->first();
        $this->assertNotNull($day2);
        $this->assertSame('late', $day2->status);

        $eval2 = Shift::evaluateAttendance($employee->resolveShiftSchedule(), '2026-12-11', $day2->check_in, $day2->check_out);
        $this->assertSame(16, $eval2['late_minutes']);
        $this->assertSame('overtime', $eval2['out_status']);
        $this->assertSame(40, $eval2['overtime_minutes']);
        $this->assertSame(0, $eval2['early_out_minutes']);

        // Overnight shift check (22:00 -> 06:00 next day, out at 06:30 -> 30m Overtime)
        $overnightSchedule = [
            'id' => 99,
            'name' => 'Night Shift',
            'in_time' => '22:00:00',
            'out_time' => '06:00:00',
            'grace_minutes' => 10,
            'is_overnight' => true,
        ];
        $evalNight = Shift::evaluateAttendance($overnightSchedule, '2026-12-11', '22:05:00', '06:30:00');
        $this->assertSame(0, $evalNight['late_minutes']);
        $this->assertSame('overtime', $evalNight['out_status']);
        $this->assertSame(30, $evalNight['overtime_minutes']);
    }
}
