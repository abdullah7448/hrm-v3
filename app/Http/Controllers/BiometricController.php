<?php

namespace App\Http\Controllers;

use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Company;
use App\Models\User;
use App\Services\BiometricAttendanceService;
use App\Services\TelegramAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class BiometricController extends Controller
{
    public function __construct(
        protected BiometricAttendanceService $service,
        protected TelegramAttendanceService $telegram
    ) {}

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $companyId = $this->getActiveCompanyId();
        $isSuperAdminGlobal = $user->hasRole('Super Admin') && empty($companyId);

        $devicesQuery = BiometricDevice::with('company:id,name')->withCount('logs')->latest();
        if (! $isSuperAdminGlobal) {
            $devicesQuery->where('company_id', $companyId);
        }
        $devices = $devicesQuery->get();

        $logsQuery = BiometricLog::with(['device:id,name,cloud_id', 'user:id,name,emp_id,photo,designation,department', 'company:id,name'])
            ->latest('punch_time')
            ->latest('id')
            ->limit(100);
        if (! $isSuperAdminGlobal) {
            $logsQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhereNull('company_id');
            });
        }
        $logs = $logsQuery->get();

        $employeesQuery = User::whereDoesntHave('roles', function ($q) {
            $q->whereIn('name', ['Super Admin', 'Company Admin']);
        })->with('company:id,name')->orderBy('name');

        if (! $isSuperAdminGlobal) {
            $employeesQuery->where('company_id', $companyId);
        }
        $employees = $employeesQuery->get([
            'id', 'company_id', 'name', 'email', 'emp_id', 'tipsoi_identifier', 'rfid', 'telegram_id', 'designation', 'department', 'shift_type', 'photo',
        ]);

        $companies = $isSuperAdminGlobal
            ? Company::orderBy('name')->get(['id', 'name'])
            : Company::where('id', $companyId)->get(['id', 'name']);

        $wsPort = (int) env('BIOMETRIC_WS_PORT', 7788);
        $localIp = $this->detectLanIp();

        return Inertia::render('Admin/Biometric/Index', [
            'devices' => $devices,
            'logs' => $logs,
            'employees' => $employees,
            'companies' => $companies,
            'activeCompanyId' => $companyId ? (int) $companyId : null,
            'isGlobalMode' => $isSuperAdminGlobal,
            'wsConfig' => [
                'port' => $wsPort,
                'lan_ip' => $localIp,
                'ws_url' => "ws://{$localIp}:{$wsPort}",
                'command' => 'npm run biometric-server',
            ],
            'telegramConfig' => $this->telegram->getSettings(),
        ]);
    }

    public function liveFeed()
    {
        /** @var User $user */
        $user = Auth::user();
        $companyId = $this->getActiveCompanyId();
        $isSuperAdminGlobal = $user->hasRole('Super Admin') && empty($companyId);

        $devicesQuery = BiometricDevice::with('company:id,name')->withCount('logs')->latest();
        if (! $isSuperAdminGlobal) {
            $devicesQuery->where('company_id', $companyId);
        }

        $logsQuery = BiometricLog::with(['device:id,name,cloud_id', 'user:id,name,emp_id,photo,designation,department', 'company:id,name'])
            ->latest('punch_time')
            ->latest('id')
            ->limit(100);
        if (! $isSuperAdminGlobal) {
            $logsQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhereNull('company_id');
            });
        }

        return response()->json([
            'devices' => $devicesQuery->get(),
            'logs' => $logsQuery->get(),
            'server_time' => now()->format('h:i:s A'),
        ]);
    }

    public function storeDevice(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $activeCompanyId = $this->getActiveCompanyId();
        $isSuperAdminGlobal = $user->hasRole('Super Admin') && empty($activeCompanyId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cloud_id' => 'required|string|max:100|unique:biometric_devices,cloud_id',
            'device_id_number' => 'nullable|string|max:50',
            'location' => 'nullable|string|max:255',
            'ip_address' => 'nullable|string|max:60',
            'company_id' => $isSuperAdminGlobal ? 'required|integer|exists:companies,id' : 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $targetCompanyId = $isSuperAdminGlobal ? (int) $validated['company_id'] : (int) $activeCompanyId;

        BiometricDevice::create([
            'company_id' => $targetCompanyId,
            'name' => trim($validated['name']),
            'cloud_id' => trim($validated['cloud_id']),
            'device_id_number' => $validated['device_id_number'] ?? null,
            'location' => $validated['location'] ?? null,
            'ip_address' => $validated['ip_address'] ?? null,
            'protocol' => 'websocket',
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Biometric device registered successfully!');
    }

    public function updateDevice(Request $request, BiometricDevice $device)
    {
        $this->authorizeCompanyScope($device->company_id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cloud_id' => 'required|string|max:100|unique:biometric_devices,cloud_id,' . $device->id,
            'device_id_number' => 'nullable|string|max:50',
            'location' => 'nullable|string|max:255',
            'ip_address' => 'nullable|string|max:60',
            'is_active' => 'boolean',
        ]);

        $device->update([
            'name' => trim($validated['name']),
            'cloud_id' => trim($validated['cloud_id']),
            'device_id_number' => $validated['device_id_number'] ?? null,
            'location' => $validated['location'] ?? null,
            'ip_address' => $validated['ip_address'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Biometric device updated successfully!');
    }

    public function destroyDevice(BiometricDevice $device)
    {
        $this->authorizeCompanyScope($device->company_id);
        $device->delete();

        return back()->with('success', 'Biometric device removed.');
    }

    public function toggleDevice(BiometricDevice $device)
    {
        $this->authorizeCompanyScope($device->company_id);
        $device->update(['is_active' => ! $device->is_active]);

        return back()->with('success', "Device '{$device->name}' " . ($device->is_active ? 'activated.' : 'deactivated.'));
    }

    public function mapEmployee(Request $request, User $employee)
    {
        $this->authorizeCompanyScope($employee->company_id);

        $validated = $request->validate([
            'tipsoi_identifier' => 'nullable|string|max:100',
            'rfid' => 'nullable|string|max:100',
            'telegram_id' => 'nullable|string|max:100',
        ]);

        $employee->update([
            'tipsoi_identifier' => filled($validated['tipsoi_identifier'] ?? null) ? trim($validated['tipsoi_identifier']) : null,
            'rfid' => filled($validated['rfid'] ?? null) ? trim($validated['rfid']) : null,
            'telegram_id' => filled($validated['telegram_id'] ?? null) ? trim($validated['telegram_id']) : null,
        ]);

        return back()->with('success', "Biometric & Telegram ID updated for {$employee->name}!");
    }

    public function updateTelegramSettings(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'boolean',
            'bot_token' => 'nullable|string|max:255',
            'chat_id' => 'nullable|string|max:100',
            'group_invite_url' => 'nullable|string|max:255',
        ]);

        $this->telegram->saveSettings($validated);

        return back()->with('success', 'Telegram group notification settings saved!');
    }

    public function detectTelegramChats(Request $request)
    {
        $validated = $request->validate([
            'bot_token' => 'nullable|string|max:255',
        ]);

        $result = $this->telegram->detectGroupChats($validated['bot_token'] ?? null);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function testTelegram(Request $request)
    {
        $validated = $request->validate([
            'bot_token' => 'nullable|string|max:255',
            'chat_id' => 'nullable|string|max:100',
        ]);

        $result = $this->telegram->sendTestMessage(
            $validated['bot_token'] ?? null,
            $validated['chat_id'] ?? null
        );

        if ($result['sent']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function simulatePunch(Request $request)
    {
        $validated = $request->validate([
            'cloud_id' => 'required|string|max:100',
            'enroll_id' => 'required|string|max:100',
            'punch_time' => 'nullable|date',
            'verify_mode' => 'nullable|string|max:40',
        ]);

        $device = BiometricDevice::where('cloud_id', trim($validated['cloud_id']))->first();
        if ($device) {
            $this->authorizeCompanyScope($device->company_id);
        }

        $result = $this->service->handlePunchRecords([
            'cloudid' => trim($validated['cloud_id']),
            'record' => [[
                'enrollid' => trim($validated['enroll_id']),
                'time' => $validated['punch_time'] ? \Carbon\Carbon::parse($validated['punch_time'])->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'mode' => $validated['verify_mode'] ?: 'fingerprint',
                'inout' => 'auto',
            ]],
        ], $request->ip());

        if ($result['processed'] > 0) {
            return back()->with('success', 'Test punch processed & recorded into Attendance!');
        }
        if ($result['duplicates'] > 0) {
            return back()->with('success', 'Test punch received (ignored as duplicate within 2 minutes of check-in).');
        }

        return back()->with('error', 'Test punch received, but device or Enroll ID did not match. Check Live Logs below.');
    }

    public function reprocessLog(BiometricLog $log)
    {
        if ($log->company_id) {
            $this->authorizeCompanyScope($log->company_id);
        }

        $result = $this->service->reprocessLog($log);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function destroyLog(BiometricLog $log)
    {
        if ($log->company_id) {
            $this->authorizeCompanyScope($log->company_id);
        }

        $log->delete();

        return back()->with('success', 'Biometric log removed.');
    }

    public function clearLogs()
    {
        /** @var User $user */
        $user = Auth::user();
        $companyId = $this->getActiveCompanyId();
        $isSuperAdminGlobal = $user->hasRole('Super Admin') && empty($companyId);

        $query = BiometricLog::query();
        if (! $isSuperAdminGlobal) {
            $query->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhereNull('company_id');
            });
        }

        $deleted = $query->delete();

        return back()->with('success', "Cleared {$deleted} biometric log(s).");
    }

    protected function authorizeCompanyScope(?int $targetCompanyId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $activeCompanyId = $this->getActiveCompanyId();

        if ($user->hasRole('Super Admin') && empty($activeCompanyId)) {
            return;
        }

        if ((int) $targetCompanyId !== (int) $activeCompanyId) {
            abort(403, 'Unauthorized company scope.');
        }
    }

    protected function detectLanIp(): string
    {
        $host = gethostname();
        if ($host) {
            $ips = gethostbynamel($host);
            if (is_array($ips)) {
                foreach ($ips as $ip) {
                    if ($ip !== '127.0.0.1' && str_starts_with($ip, '192.168.')) {
                        return $ip;
                    }
                }
                foreach ($ips as $ip) {
                    if ($ip !== '127.0.0.1') {
                        return $ip;
                    }
                }
            }
        }

        return '127.0.0.1';
    }
}
