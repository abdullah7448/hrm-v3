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
use Illuminate\Validation\Rule;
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

        return Inertia::render('Admin/Biometric/Index', [
            'devices' => $devices,
            'logs' => $logs,
            'employees' => $employees,
            'companies' => $companies,
            'activeCompanyId' => $companyId ? (int) $companyId : null,
            'isGlobalMode' => $isSuperAdminGlobal,
            'wsConfig' => $this->buildWsConfig($request),
            'telegramConfig' => $this->buildTelegramConfig($user, $isSuperAdminGlobal ? null : $companyId),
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
            'company_id' => 'required|integer|exists:companies,id',
            'enabled' => 'boolean',
            'bot_token' => 'nullable|string|max:255',
            'chat_id' => [
                'nullable', 'string', 'max:100',
                Rule::unique('companies', 'telegram_chat_id')->ignore($request->input('company_id')),
            ],
            'group_invite_url' => 'nullable|string|max:255',
        ], [
            'chat_id.unique' => 'This Telegram group is already linked to another company. Each company needs its own group.',
        ]);

        $this->authorizeCompanyScope((int) $validated['company_id']);
        $company = Company::findOrFail($validated['company_id']);

        $this->telegram->saveCompanySettings($company, $validated);

        // The bot is shared by every company, so only a Super Admin may change it.
        if ($this->isSuperAdmin() && $request->has('bot_token')) {
            $this->telegram->saveBotToken((string) ($validated['bot_token'] ?? ''));
        }

        return back()->with('success', "Telegram group settings saved for {$company->name}!");
    }

    public function detectTelegramChats(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'bot_token' => 'nullable|string|max:255',
        ]);

        $this->authorizeCompanyScope((int) $validated['company_id']);

        $result = $this->telegram->detectGroupChats(
            $this->isSuperAdmin() ? ($validated['bot_token'] ?? null) : null,
            (int) $validated['company_id']
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function testTelegram(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'bot_token' => 'nullable|string|max:255',
            'chat_id' => 'nullable|string|max:100',
        ]);

        $this->authorizeCompanyScope((int) $validated['company_id']);
        $company = Company::findOrFail($validated['company_id']);

        $chatId = trim((string) ($validated['chat_id'] ?? ''));
        if ($chatId !== '' && Company::where('telegram_chat_id', $chatId)->where('id', '!=', $company->id)->exists()) {
            return back()->with('error', 'This Telegram group is already linked to another company.');
        }

        $result = $this->telegram->sendTestMessage(
            $company,
            $chatId ?: null,
            $this->isSuperAdmin() ? ($validated['bot_token'] ?? null) : null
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

    protected function isSuperAdmin(): bool
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->hasRole('Super Admin');
    }

    protected function buildTelegramConfig(User $user, $companyId): array
    {
        $isSuperAdmin = $user->hasRole('Super Admin');
        $botToken = $this->telegram->getBotToken();

        $companies = Company::orderBy('name')
            ->when($companyId, fn ($q) => $q->where('id', $companyId))
            ->get(['id', 'name', 'telegram_enabled', 'telegram_chat_id', 'telegram_group_invite_url']);

        return [
            'can_manage_bot' => $isSuperAdmin,
            // The shared bot token is only revealed to Super Admins.
            'bot_token' => $isSuperAdmin ? $botToken : '',
            'has_bot_token' => $botToken !== '',
            'companies' => $companies->map(fn (Company $c) => $this->telegram->getCompanySettings($c))->values(),
        ];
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

    protected function buildWsConfig(Request $request): array
    {
        $wsPort = (int) (config('services.biometric.ws_port') ?: 7788);
        $configuredPublicUrl = trim((string) config('services.biometric.ws_public_url', ''));
        ['public_ip' => $publicIp, 'lan_ip' => $lanIp] = $this->detectServerIps();

        $requestHost = trim((string) $request->getHost());
        $isLocalRequest = in_array(strtolower($requestHost), ['localhost', '127.0.0.1', '::1', ''], true);

        if ($configuredPublicUrl !== '') {
            $wsUrl = $configuredPublicUrl;
            $wssUrl = preg_replace('/^ws:\/\//i', 'wss://', $configuredPublicUrl);
            $recommendedHost = parse_url($configuredPublicUrl, PHP_URL_HOST) ?: ($publicIp ?: $requestHost ?: $lanIp);
        } elseif (! $isLocalRequest) {
            // On a VPS, prefer direct Public IPv4 if detected (bypasses Cloudflare proxy restrictions on port 7788)
            $recommendedHost = $publicIp ?: $requestHost;
            $wsUrl = "ws://{$recommendedHost}:{$wsPort}";
            $wssUrl = "wss://{$recommendedHost}:{$wsPort}";
        } else {
            $recommendedHost = $lanIp;
            $wsUrl = "ws://{$lanIp}:{$wsPort}";
            $wssUrl = "wss://{$lanIp}:{$wsPort}";
        }

        return [
            'port' => $wsPort,
            'host' => $recommendedHost,
            'public_ip' => $publicIp,
            'lan_ip' => $lanIp,
            'is_live_server' => ! $isLocalRequest,
            'ws_url' => $wsUrl,
            'wss_url' => $wssUrl,
            'domain_ws_url' => (! $isLocalRequest && $requestHost && $requestHost !== $recommendedHost)
                ? "ws://{$requestHost}:{$wsPort}"
                : null,
            'command' => 'npm run biometric-server',
            'pm2_command' => 'pm2 start scripts/biometric-ws-server.mjs --name bluhrm-biometric && pm2 save',
        ];
    }

    protected function detectServerIps(): array
    {
        $publicIps = [];
        $lanIps = [];

        if (function_exists('net_get_interfaces')) {
            $interfaces = @net_get_interfaces();
            if (is_array($interfaces)) {
                foreach ($interfaces as $name => $iface) {
                    $lowerName = strtolower((string) $name);
                    if (str_starts_with($lowerName, 'lo') || str_starts_with($lowerName, 'docker') || str_starts_with($lowerName, 'br-') || str_starts_with($lowerName, 'veth')) {
                        continue;
                    }
                    foreach ($iface['unicast'] ?? [] as $uni) {
                        $addr = $uni['address'] ?? '';
                        if (! filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                            continue;
                        }
                        if ($addr === '127.0.0.1' || str_starts_with($addr, '127.') || str_starts_with($addr, '169.254.')) {
                            continue;
                        }
                        if (filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                            $publicIps[] = $addr;
                        } else {
                            $lanIps[] = $addr;
                        }
                    }
                }
            }
        }

        $host = gethostname();
        if ($host) {
            $ips = @gethostbynamel($host);
            if (is_array($ips)) {
                foreach ($ips as $addr) {
                    if (! filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        continue;
                    }
                    if (str_starts_with($addr, '127.') || str_starts_with($addr, '169.254.')) {
                        continue;
                    }
                    if (filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        $publicIps[] = $addr;
                    } else {
                        $lanIps[] = $addr;
                    }
                }
            }
        }

        $preferredLan = '127.0.0.1';
        foreach ($lanIps as $ip) {
            if (str_starts_with($ip, '192.168.')) {
                $preferredLan = $ip;
                break;
            }
        }
        if ($preferredLan === '127.0.0.1' && ! empty($lanIps)) {
            $preferredLan = $lanIps[0];
        }

        return [
            'public_ip' => $publicIps[0] ?? null,
            'lan_ip' => $preferredLan,
        ];
    }
}
