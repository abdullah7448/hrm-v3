<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricLog;
use App\Models\Company;
use App\Models\User;
use App\Services\BiometricAttendanceService;
use App\Services\TipsoiSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TipsoiAutoSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tipsoi.base_url' => 'https://api-inovace360.com/api/v1',
            'services.tipsoi.api_token' => 'test-tipsoi-token',
            'services.biometric.ws_secret' => 'test-cron-secret',
        ]);

        Cache::forget(TipsoiSyncService::CACHE_LAST_SYNC_TIME);
        Cache::forget(TipsoiSyncService::CACHE_LAST_SYNCED_AT);
        Cache::forget(TipsoiSyncService::CACHE_LAST_AUTO_ATTEMPT);
    }

    public function test_auto_sync_endpoint_fetches_check_in_and_check_out_and_throttles_repeat_calls(): void
    {
        $company = Company::create([
            'name' => 'Buzzblu Hub',
            'email' => 'hub@example.com',
            'status' => 'active',
        ]);

        $employee = User::create([
            'company_id' => $company->id,
            'emp_id' => 'EMP-01',
            'name' => 'Md Saddam Hossain',
            'email' => 'saddam@example.com',
            'password' => bcrypt('password'),
            'tipsoi_identifier' => 'MdSaddamHossain72423216',
            'shift_type' => 'morning',
            'is_active' => true,
        ]);

        $today = Carbon::today()->toDateString();
        $checkInStr = "{$today} 09:05:00";
        $checkOutStr = "{$today} 18:10:30";

        Http::fake([
            'https://api-inovace360.com/api/v1/logs*' => Http::response([
                'data' => [
                    [
                        'person_identifier' => 'MdSaddamHossain72423216',
                        'logged_time' => $checkInStr,
                        'sync_time' => $checkInStr,
                        'device_identifier' => '60645',
                        'type' => 'fingerprint',
                    ],
                    [
                        'person_identifier' => 'MdSaddamHossain72423216',
                        'logged_time' => $checkOutStr,
                        'sync_time' => $checkOutStr,
                        'device_identifier' => '60645',
                        'type' => 'fingerprint',
                    ],
                ],
                'meta' => ['last_page' => 1],
            ], 200),
        ]);

        $res1 = $this->actingAs($employee)->postJson('/attendance/auto-sync-tipsoi');
        $res1->assertOk()
            ->assertJson([
                'status' => true,
                'configured' => true,
                'throttled' => false,
                'processed' => 2,
                'changes' => 2,
            ]);

        $attendance = Attendance::where('user_id', $employee->id)->where('date', $today)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('09:05:00', $attendance->check_in);
        $this->assertSame('18:10:30', $attendance->check_out);
        $this->assertSame('present', $attendance->status);
        $this->assertSame(546, (int) $attendance->working_minutes);

        $this->assertSame(2, BiometricLog::where('user_id', $employee->id)->count());

        // Immediate second call must be throttled with zero additional Tipsoi HTTP requests
        $res2 = $this->actingAs($employee)->postJson('/attendance/auto-sync-tipsoi');
        $res2->assertOk()
            ->assertJson([
                'status' => true,
                'throttled' => true,
                'changes' => 0,
            ]);

        Http::assertSentCount(1);
    }

    public function test_cron_api_endpoint_requires_valid_secret_and_syncs_attendance(): void
    {
        $company = Company::create([
            'name' => 'Buzzblu Hub',
            'email' => 'hub2@example.com',
            'status' => 'active',
        ]);

        $employee = User::create([
            'company_id' => $company->id,
            'emp_id' => 'EMP-02',
            'name' => 'Rizbi Hasan',
            'email' => 'rizbi@example.com',
            'password' => bcrypt('password'),
            'tipsoi_identifier' => 'RizbiHasan68153422',
            'shift_type' => 'morning',
            'is_active' => true,
        ]);

        $today = Carbon::today()->toDateString();

        Http::fake([
            'https://api-inovace360.com/api/v1/logs*' => Http::response([
                'data' => [
                    [
                        'person_identifier' => 'RizbiHasan68153422',
                        'logged_time' => "{$today} 09:25:00",
                        'sync_time' => "{$today} 09:25:05",
                        'device_identifier' => '60578',
                        'type' => 'fingerprint',
                    ],
                ],
                'meta' => ['last_page' => 1],
            ], 200),
        ]);

        // Unauthorized without secret
        $this->getJson('/api/cron/tipsoi-sync')->assertStatus(401);

        // Authorized with expected secret
        $secret = BiometricAttendanceService::expectedSecret();
        $this->getJson("/api/cron/tipsoi-sync?secret={$secret}")
            ->assertOk()
            ->assertJson([
                'status' => true,
                'changes' => 1,
            ]);

        $attendance = Attendance::where('user_id', $employee->id)->where('date', $today)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('09:25:00', $attendance->check_in);
        $this->assertSame('late', $attendance->status);
    }
}
