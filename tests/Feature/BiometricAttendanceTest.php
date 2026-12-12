<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Company;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\BiometricAttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BiometricAttendanceTest extends TestCase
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

    public function test_biometric_device_registration_live_punches_and_reprocess(): void
    {
        $companyA = Company::create(['name' => 'Company A', 'email' => 'a@test.com', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'email' => 'b@test.com', 'status' => 'active']);

        $empA = User::create([
            'company_id' => $companyA->id,
            'name' => 'Rahim Uddin',
            'email' => 'rahim@a.test',
            'emp_id' => 'EMP-101',
            'shift_type' => 'morning',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $empA->assignRole('Employee');

        // 1. Register device with Cloud ID P4060645 under Company A
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('biometric.devices.store'), [
                'name' => 'Main Gate Machine',
                'cloud_id' => 'P4060645',
                'location' => 'Reception',
                'is_active' => true,
            ])->assertRedirect();

        $device = BiometricDevice::where('cloud_id', 'P4060645')->firstOrFail();
        $secret = BiometricAttendanceService::expectedSecret();

        // 2. Unauthorized bridge request fails with 401
        $this->postJson('/api/biometric/register', ['cloudid' => 'P4060645'])->assertUnauthorized();

        // 3. Authorized WebSocket device reg updates online status and firmware
        $this->postJson('/api/biometric/register', [
            'cmd' => 'reg',
            'cloudid' => 'P4060645',
            'sn' => 'SN-999888',
            'remote_ip' => '192.168.1.50',
            'devinfo' => [
                'modelname' => 'AI-Face-Pro',
                'firmware' => 'v6.2',
                'mac' => 'AA-BB-CC-DD-EE-FF',
                'useduser' => 12,
                'usedlog' => 350,
            ],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('ret', 'reg')
            ->assertJsonPath('result', true);

        $device->refresh();
        $this->assertTrue($device->is_online);
        $this->assertSame('AI-Face-Pro', $device->model_name);

        // 4. Punch before Enroll ID is mapped -> logged as unmatched_user
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'count' => 1,
            'logindex' => 1,
            'record' => [[
                'enrollid' => 55,
                'time' => '2026-12-09 09:05:00',
                'verify' => 1,
                'status' => 0,
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('summary.unmatched', 1);

        $unmatchedLog = BiometricLog::where('enroll_id', '55')->firstOrFail();
        $this->assertSame('unmatched_user', $unmatchedLog->status);

        // 5. Map Employee to Enroll ID 55 and Reprocess -> Attendance created (Present)
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('biometric.employees.map', $empA->id), [
                'tipsoi_identifier' => '55',
                'rfid' => 'RF-5500',
            ])->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('biometric.logs.reprocess', $unmatchedLog->id))
            ->assertRedirect();

        $att = Attendance::where('user_id', $empA->id)->where('date', '2026-12-09')->firstOrFail();
        $this->assertSame('09:05:00', $att->check_in);
        $this->assertSame('present', $att->status);

        // 6. Evening check-out punch via WebSocket bridge -> updates check_out & working_minutes
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'count' => 1,
            'logindex' => 2,
            'record' => [[
                'enrollid' => 55,
                'time' => '2026-12-09 17:35:00',
                'verify' => 1,
                'status' => 1,
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('summary.processed', 1);

        $att->refresh();
        $this->assertSame('17:35:00', $att->check_out);
        $this->assertSame(510, (int) $att->working_minutes);

        // 6b. 1st punch = In Time, 2nd punch (even seconds later) = Out Time; exact same-second replay ignored
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'record' => [
                ['enrollid' => 55, 'time' => '2026-12-10 09:00:00', 'verify' => 1],
                ['enrollid' => 55, 'time' => '2026-12-10 09:00:00', 'verify' => 1],
                ['enrollid' => 55, 'time' => '2026-12-10 09:00:15', 'verify' => 1],
            ],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('summary.processed', 2)
            ->assertJsonPath('summary.duplicates', 1);

        $attDay2 = Attendance::where('user_id', $empA->id)->where('date', '2026-12-10')->firstOrFail();
        $this->assertSame('09:00:00', $attDay2->check_in);
        $this->assertSame('09:00:15', $attDay2->check_out);

        // Later evening punch updates Check-Out to latest time
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'record' => [
                ['enrollid' => 55, 'time' => '2026-12-10 18:00:00', 'verify' => 1],
            ],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('summary.processed', 1);

        $attDay2->refresh();
        $this->assertSame('18:00:00', $attDay2->check_out);
        $this->assertSame(540, (int) $attDay2->working_minutes);

        // 7. Strict company isolation: Device under Company B cannot match Company A's employee
        BiometricDevice::create([
            'company_id' => $companyB->id,
            'name' => 'Company B Machine',
            'cloud_id' => 'B9999999',
            'is_active' => true,
        ]);

        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'B9999999',
            'count' => 1,
            'record' => [[
                'enrollid' => 55,
                'time' => '2026-12-09 09:20:00',
                'verify' => 1,
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])
            ->assertOk()
            ->assertJsonPath('summary.unmatched', 1);
    }

    public function test_telegram_group_auto_post_on_check_in_and_check_out(): void
    {
        Http::fake([
            'https://api.telegram.org/botTEST_BOT_TOKEN/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 777],
            ], 200),
            'https://api.telegram.org/botTEST_BOT_TOKEN/getUpdates*' => Http::response([
                'ok' => true,
                'result' => [[
                    'message' => [
                        'chat' => [
                            'id' => -10099887766,
                            'title' => 'Attendance Group',
                            'type' => 'supergroup',
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $company = Company::create(['name' => 'Alpha Tech', 'email' => 'alpha@test.com', 'status' => 'active']);
        $emp = User::create([
            'company_id' => $company->id,
            'name' => 'Karim Ahmed',
            'email' => 'karim@alpha.test',
            'emp_id' => 'EMP-201',
            'tipsoi_identifier' => '871',
            'shift_type' => 'morning',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $emp->assignRole('Employee');

        BiometricDevice::create([
            'company_id' => $company->id,
            'name' => 'Hub',
            'cloud_id' => 'P4060645',
            'is_active' => true,
        ]);

        // 1. Save Telegram group settings & detect chats
        $this->actingAs($this->superAdmin)
            ->post(route('biometric.telegram.detect-chats'), ['company_id' => $company->id, 'bot_token' => 'TEST_BOT_TOKEN'])
            ->assertOk()
            ->assertJsonPath('chats.0.id', '-10099887766');

        $this->actingAs($this->superAdmin)
            ->post(route('biometric.telegram.settings'), [
                'company_id' => $company->id,
                'enabled' => true,
                'bot_token' => 'TEST_BOT_TOKEN',
                'chat_id' => '-10099887766',
                'group_invite_url' => 'https://t.me/+cUWlS0dmWRJlYjg9',
            ])->assertRedirect();

        // 2. Map employee telegram_id via Employee Mapping endpoint
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->post(route('biometric.employees.map', $emp->id), [
                'tipsoi_identifier' => '871',
                'rfid' => null,
                'telegram_id' => '@karim_dev',
            ])->assertRedirect();

        $this->assertSame('@karim_dev', $emp->fresh()->telegram_id);

        $secret = BiometricAttendanceService::expectedSecret();

        // 3. Morning Check-In punch -> posts In Time with 12h AM/PM + @karim_dev
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'record' => [[
                'enrollid' => '871',
                'time' => '2026-12-10 09:05:00',
                'mode' => 'FP',
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])->assertOk();

        // 4. Exact same-timestamp duplicate punch -> should NOT send another Telegram message
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'record' => [[
                'enrollid' => '871',
                'time' => '2026-12-10 09:05:00',
                'mode' => 'FP',
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])->assertOk();

        // 5. Evening Check-Out punch -> posts Out Time with 12h PM + working duration
        $this->postJson('/api/biometric/punch', [
            'cmd' => 'sendlog',
            'cloudid' => 'P4060645',
            'record' => [[
                'enrollid' => '871',
                'time' => '2026-12-10 18:15:00',
                'mode' => 'FP',
            ]],
        ], ['X-BIOMETRIC-SECRET' => $secret])->assertOk();

        Http::assertSentCount(3); // 1 getUpdates + 1 Check-In + 1 Check-Out (duplicate ignored)

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/sendMessage')
                && $request['chat_id'] === '-10099887766'
                && str_contains($request['text'], 'In Time')
                && str_contains($request['text'], '09:05 AM')
                && str_contains($request['text'], '@karim_dev');
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/sendMessage')
                && $request['chat_id'] === '-10099887766'
                && str_contains($request['text'], 'Out Time')
                && str_contains($request['text'], '06:15 PM')
                && str_contains($request['text'], '9h 10m')
                && str_contains($request['text'], '@karim_dev');
        });
    }

    public function test_each_company_posts_only_to_its_own_telegram_group(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);

        $companyA = Company::create(['name' => 'Company A', 'email' => 'a@test.com', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'email' => 'b@test.com', 'status' => 'active']);
        $companyC = Company::create(['name' => 'Company C', 'email' => 'c@test.com', 'status' => 'active']);

        $this->actingAs($this->superAdmin)->post(route('biometric.telegram.settings'), [
            'company_id' => $companyA->id, 'enabled' => true, 'bot_token' => 'SHARED_BOT', 'chat_id' => '-100111',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->superAdmin)->post(route('biometric.telegram.settings'), [
            'company_id' => $companyB->id, 'enabled' => true, 'chat_id' => '-100222',
        ])->assertSessionHasNoErrors();

        // The same group cannot be linked to a second company.
        $this->actingAs($this->superAdmin)->post(route('biometric.telegram.settings'), [
            'company_id' => $companyC->id, 'enabled' => true, 'chat_id' => '-100111',
        ])->assertSessionHasErrors('chat_id');
        $this->assertNull($companyC->fresh()->telegram_chat_id);

        $makeEmployee = function (Company $company, string $enrollId, string $email) {
            $emp = User::create([
                'company_id' => $company->id,
                'name' => "Emp {$enrollId}",
                'email' => $email,
                'tipsoi_identifier' => $enrollId,
                'shift_type' => 'morning',
                'password' => bcrypt('password123'),
                'is_active' => true,
                'employment_status' => 'active',
            ]);
            $emp->assignRole('Employee');

            return $emp;
        };

        $makeEmployee($companyA, '501', 'a1@test.com');
        $makeEmployee($companyB, '601', 'b1@test.com');
        $makeEmployee($companyC, '701', 'c1@test.com');

        BiometricDevice::create(['company_id' => $companyA->id, 'name' => 'A Gate', 'cloud_id' => 'DEV-A', 'is_active' => true]);
        BiometricDevice::create(['company_id' => $companyB->id, 'name' => 'B Gate', 'cloud_id' => 'DEV-B', 'is_active' => true]);
        BiometricDevice::create(['company_id' => $companyC->id, 'name' => 'C Gate', 'cloud_id' => 'DEV-C', 'is_active' => true]);

        $secret = BiometricAttendanceService::expectedSecret();
        foreach (['DEV-A' => '501', 'DEV-B' => '601', 'DEV-C' => '701'] as $cloudId => $enrollId) {
            $this->postJson('/api/biometric/punch', [
                'cmd' => 'sendlog',
                'cloudid' => $cloudId,
                'record' => [['enrollid' => $enrollId, 'time' => '2026-12-10 09:05:00', 'mode' => 'FP']],
            ], ['X-BIOMETRIC-SECRET' => $secret])->assertOk();
        }

        $sent = collect(Http::recorded())
            ->map(fn ($pair) => $pair[0])
            ->filter(fn ($req) => str_contains($req->url(), '/sendMessage'));

        // A -> only A's group, B -> only B's group, C (no group configured) -> nothing.
        $this->assertCount(2, $sent);
        $this->assertTrue($sent->contains(fn ($r) => $r['chat_id'] === '-100111' && str_contains($r['text'], 'Company A') && ! str_contains($r['text'], 'Company B')));
        $this->assertTrue($sent->contains(fn ($r) => $r['chat_id'] === '-100222' && str_contains($r['text'], 'Company B') && ! str_contains($r['text'], 'Company A')));
        $this->assertFalse($sent->contains(fn ($r) => str_contains($r['text'], 'Company C')));
    }

    public function test_company_admin_cannot_touch_shared_bot_or_other_company_group(): void
    {
        $companyA = Company::create(['name' => 'Company A', 'email' => 'a@test.com', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'email' => 'b@test.com', 'status' => 'active']);

        SystemSetting::setValue('telegram_bot_token', 'SHARED_BOT');

        $admin = User::factory()->create([
            'company_id' => $companyA->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $admin->assignRole('Company Admin');

        // Own company: allowed, but the shared bot token is ignored.
        $this->actingAs($admin)->post(route('biometric.telegram.settings'), [
            'company_id' => $companyA->id, 'enabled' => true, 'bot_token' => 'HIJACK', 'chat_id' => '-100111',
        ])->assertSessionHasNoErrors();
        $this->assertSame('-100111', $companyA->fresh()->telegram_chat_id);
        $this->assertSame('SHARED_BOT', SystemSetting::getValue('telegram_bot_token'));

        // Another company: forbidden.
        $this->actingAs($admin)->post(route('biometric.telegram.settings'), [
            'company_id' => $companyB->id, 'enabled' => true, 'chat_id' => '-100222',
        ])->assertForbidden();
        $this->assertNull($companyB->fresh()->telegram_chat_id);
    }
}
