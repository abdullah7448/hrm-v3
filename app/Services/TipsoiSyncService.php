<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TipsoiSyncService
{
    public const CACHE_LAST_SYNC_TIME = 'tipsoi_last_sync_time';
    public const CACHE_LAST_SYNCED_AT = 'tipsoi_last_synced_at';
    public const CACHE_LAST_AUTO_ATTEMPT = 'tipsoi_auto_sync_last_attempt_ts';
    public const CACHE_LOCK_KEY = 'tipsoi_sync_execution_lock';

    public function __construct(
        protected TelegramAttendanceService $telegram
    ) {}

    public function isConfigured(): bool
    {
        $apiUrl = trim((string) (config('services.tipsoi.base_url') ?: 'https://api-inovace360.com/api/v1'));
        $apiToken = trim((string) config('services.tipsoi.api_token', ''));

        return $apiUrl !== '' && $apiToken !== '';
    }

    /**
     * Throttled automatic sync safe to invoke from polling endpoints and web traffic.
     */
    public function syncIfDue(int $intervalSeconds = 20): array
    {
        if (! $this->isConfigured()) {
            return [
                'status' => false,
                'configured' => false,
                'throttled' => false,
                'skipped' => true,
                'processed' => 0,
                'changes' => 0,
                'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                'message' => 'Tipsoi API token is not configured.',
            ];
        }

        $nowTs = time();
        $lastAttemptTs = (int) Cache::get(self::CACHE_LAST_AUTO_ATTEMPT, 0);

        if (($nowTs - $lastAttemptTs) < $intervalSeconds) {
            return [
                'status' => true,
                'configured' => true,
                'throttled' => true,
                'skipped' => true,
                'processed' => 0,
                'changes' => 0,
                'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                'message' => 'Recently synced.',
            ];
        }

        Cache::put(self::CACHE_LAST_AUTO_ATTEMPT, $nowTs, now()->addMinutes(5));

        return $this->sync(null, 12, true);
    }

    /**
     * Fetch logs incrementally from Tipsoi Cloud API and update Attendance, BiometricLog & Telegram.
     */
    public function sync(?string $forcedDate = null, int $timeoutSeconds = 25, bool $isAuto = false): array
    {
        $apiUrl = rtrim((string) (config('services.tipsoi.base_url') ?: 'https://api-inovace360.com/api/v1'), '/');
        $apiToken = trim((string) config('services.tipsoi.api_token', ''));

        if ($apiUrl === '' || $apiToken === '') {
            return [
                'status' => false,
                'configured' => false,
                'throttled' => false,
                'skipped' => true,
                'processed' => 0,
                'changes' => 0,
                'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                'message' => 'Tipsoi Base URL or API Token is missing in .env / config.',
            ];
        }

        $lock = Cache::lock(self::CACHE_LOCK_KEY, 60);
        if (! $lock->get()) {
            return [
                'status' => true,
                'configured' => true,
                'throttled' => false,
                'skipped' => true,
                'processed' => 0,
                'changes' => 0,
                'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                'message' => 'Tipsoi sync is already running.',
            ];
        }

        try {
            $now = Carbon::now();
            $endTime = $now->format('Y-m-d H:i:s');
            $startTime = $this->resolveStartTime($forcedDate, $now);

            $page = 1;
            $lastPage = 1;
            $maxSyncTime = $startTime;
            $processedCount = 0;
            $changesCount = 0;
            $todayStr = Carbon::today()->toDateString();
            $freshCutoff = $now->copy()->subHours(3);

            do {
                $response = Http::timeout($timeoutSeconds)->get("{$apiUrl}/logs", [
                    'api_token' => $apiToken,
                    'start' => $startTime,
                    'end' => $endTime,
                    'criteria' => 'sync_time',
                    'order_key' => 'sync_time',
                    'order_direction' => 'asc',
                    'per_page' => 500,
                    'page' => $page,
                ]);

                if ($response->failed()) {
                    Log::error('Tipsoi API Sync Failed: ' . $response->body());

                    return [
                        'status' => false,
                        'configured' => true,
                        'throttled' => false,
                        'skipped' => false,
                        'processed' => $processedCount,
                        'changes' => $changesCount,
                        'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                        'message' => 'Failed to connect to Tipsoi API. Check token or connection.',
                    ];
                }

                $json = $response->json();
                $logs = is_array($json['data'] ?? null) ? $json['data'] : [];
                $lastPage = (int) ($json['meta']['last_page'] ?? 1);

                if (empty($logs)) {
                    break;
                }

                foreach ($logs as $log) {
                    if (! is_array($log)) {
                        continue;
                    }

                    if (! empty($log['sync_time'])) {
                        try {
                            if (Carbon::parse($log['sync_time'])->gt(Carbon::parse($maxSyncTime))) {
                                $maxSyncTime = (string) $log['sync_time'];
                            }
                        } catch (\Throwable) {
                            // Ignore malformed sync_time
                        }
                    }

                    $personIdentifier = trim((string) ($log['person_identifier'] ?? ''));
                    if ($personIdentifier === '' || empty($log['logged_time'])) {
                        continue;
                    }

                    $user = User::where('tipsoi_identifier', $personIdentifier)->first();
                    if (! $user) {
                        continue;
                    }

                    try {
                        $loggedDateTime = Carbon::parse($log['logged_time']);
                    } catch (\Throwable) {
                        continue;
                    }

                    $date = $loggedDateTime->format('Y-m-d');
                    $time = $loggedDateTime->format('H:i:s');

                    $shiftStartTime = $user->shift_type === 'evening'
                        ? Carbon::parse($date)->setHour(14)->setMinute(0)->setSecond(0)
                        : Carbon::parse($date)->setHour(9)->setMinute(0)->setSecond(0);

                    $graceTime = (clone $shiftStartTime)->addMinutes(10);
                    $punchDateTime = Carbon::parse($date . ' ' . $time);

                    $deviceId = $log['device_identifier'] ?? ($log['device identifier'] ?? null);
                    $punchType = $log['type'] ?? 'fingerprint';
                    $syncTime = $log['sync_time'] ?? $endTime;

                    $attendance = Attendance::where('user_id', $user->id)
                        ->where('date', $date)
                        ->first();

                    $changeType = null;

                    if (! $attendance) {
                        $status = $punchDateTime->greaterThan($graceTime) ? 'late' : 'present';

                        $attendance = Attendance::create([
                            'user_id' => $user->id,
                            'company_id' => $user->company_id,
                            'person_identifier' => $personIdentifier,
                            'date' => $date,
                            'check_in' => $time,
                            'device_identifier' => $deviceId,
                            'punch_type' => $punchType,
                            'logged_time' => $log['logged_time'],
                            'sync_time' => $syncTime,
                            'status' => $status,
                        ]);
                        $changeType = 'check_in';
                    } else {
                        $existingCheckIn = Carbon::parse($attendance->date . ' ' . $attendance->check_in);

                        if ($punchDateTime->lt($existingCheckIn)) {
                            $newStatus = $punchDateTime->greaterThan($graceTime) ? 'late' : 'present';

                            $updateData = [
                                'check_in' => $time,
                                'status' => $newStatus,
                                'sync_time' => $syncTime,
                            ];

                            if (! $attendance->check_out && $existingCheckIn->gt($punchDateTime->copy()->addMinutes(2))) {
                                $updateData['check_out'] = $attendance->check_in;
                                $updateData['working_minutes'] = (int) round(abs($punchDateTime->diffInMinutes($existingCheckIn)));
                            }

                            $attendance->update($updateData);
                            $changeType = 'check_in';
                        } elseif ($punchDateTime->gt($existingCheckIn->copy()->addMinutes(2))) {
                            $existingCheckOut = $attendance->check_out
                                ? Carbon::parse($attendance->date . ' ' . $attendance->check_out)
                                : null;

                            if (! $existingCheckOut || $punchDateTime->gt($existingCheckOut)) {
                                $workingMinutes = (int) round(abs($existingCheckIn->diffInMinutes($punchDateTime)));

                                $attendance->update([
                                    'check_out' => $time,
                                    'working_minutes' => $workingMinutes,
                                    'sync_time' => $syncTime,
                                ]);
                                $changeType = 'check_out';
                            }
                        }
                    }

                    if ($changeType !== null) {
                        $changesCount++;
                        $this->recordBiometricLog($user, $attendance, $changeType, $punchDateTime, $personIdentifier, $deviceId, $punchType, $log);

                        // Send Telegram notification ONLY for fresh today punches (never spam historical backfills)
                        if ($forcedDate === null && $date === $todayStr && $punchDateTime->gte($freshCutoff)) {
                            try {
                                $this->telegram->sendPunchNotification($user, $changeType, $punchDateTime, [
                                    'status' => $attendance->status,
                                    'working_minutes' => $attendance->working_minutes,
                                    'device_name' => $deviceId ? "Tipsoi #{$deviceId}" : 'Tipsoi Cloud',
                                    'verify_mode' => $punchType ?: 'fingerprint',
                                ]);
                            } catch (\Throwable $tgErr) {
                                Log::warning('Telegram notification failed during Tipsoi sync: ' . $tgErr->getMessage());
                            }
                        }
                    }

                    $processedCount++;
                }

                $page++;
            } while ($page <= $lastPage);

            $syncedAtIso = Carbon::now()->toIso8601String();
            if ($forcedDate === null) {
                $recentFloor = $now->copy()->subMinutes(5);
                $parsedMax = Carbon::parse($maxSyncTime);
                $nextCursor = ($parsedMax->gt($recentFloor) ? $parsedMax : $recentFloor)->format('Y-m-d H:i:s');

                Cache::put(self::CACHE_LAST_SYNC_TIME, $nextCursor, now()->addDays(30));
            }
            Cache::put(self::CACHE_LAST_SYNCED_AT, $syncedAtIso, now()->addDays(30));

            return [
                'status' => true,
                'configured' => true,
                'throttled' => false,
                'skipped' => false,
                'processed' => $processedCount,
                'changes' => $changesCount,
                'last_sync_time' => $maxSyncTime,
                'last_synced_at' => $syncedAtIso,
                'message' => $changesCount > 0
                    ? "Synced {$changesCount} new/updated attendance punch(es) from Tipsoi."
                    : "Tipsoi synced ({$processedCount} log(s) checked, already up to date).",
            ];
        } catch (\Throwable $e) {
            Log::error('Tipsoi Sync Exception: ' . $e->getMessage());

            return [
                'status' => false,
                'configured' => true,
                'throttled' => false,
                'skipped' => false,
                'processed' => 0,
                'changes' => 0,
                'last_synced_at' => Cache::get(self::CACHE_LAST_SYNCED_AT),
                'message' => 'Failed to sync Tipsoi attendance: ' . $e->getMessage(),
            ];
        } finally {
            optional($lock)->release();
        }
    }

    protected function resolveStartTime(?string $forcedDate, Carbon $now): string
    {
        if ($forcedDate) {
            return Carbon::parse($forcedDate)->startOfDay()->format('Y-m-d H:i:s');
        }

        $cached = Cache::get(self::CACHE_LAST_SYNC_TIME);
        if ($cached) {
            try {
                // 60-second overlap ensures punches arriving on the boundary second are never skipped
                return Carbon::parse($cached)->subSeconds(60)->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                // Fallback below
            }
        }

        // Recover smoothly after cache:clear or fresh deploy using latest DB sync_time
        $maxDbSync = Attendance::whereNotNull('sync_time')->max('sync_time');
        if ($maxDbSync) {
            try {
                $dbCarbon = Carbon::parse($maxDbSync)->subMinutes(10);
                $monthStart = $now->copy()->startOfMonth();

                return ($dbCarbon->gt($monthStart) ? $dbCarbon : $monthStart)->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                // Fallback below
            }
        }

        return $now->copy()->startOfMonth()->format('Y-m-d H:i:s');
    }

    protected function recordBiometricLog(
        User $user,
        Attendance $attendance,
        string $changeType,
        Carbon $punchDateTime,
        string $personIdentifier,
        mixed $deviceId,
        ?string $punchType,
        array $rawLog
    ): void {
        try {
            $alreadyLogged = BiometricLog::where('user_id', $user->id)
                ->where('punch_time', $punchDateTime->format('Y-m-d H:i:s'))
                ->exists();

            if ($alreadyLogged) {
                return;
            }

            $cloudId = $deviceId ? (string) $deviceId : 'Tipsoi-Cloud';
            $matchedDevice = $deviceId
                ? BiometricDevice::where('cloud_id', 'like', "%{$deviceId}%")
                    ->orWhere('serial_number', 'like', "%{$deviceId}%")
                    ->first()
                : null;

            $actionLabel = $changeType === 'check_out'
                ? 'Checked out'
                : ($attendance->status === 'late' ? 'Checked in (Late)' : 'Checked in');

            BiometricLog::create([
                'company_id' => $user->company_id,
                'biometric_device_id' => $matchedDevice?->id,
                'user_id' => $user->id,
                'cloud_id' => $matchedDevice?->cloud_id ?: $cloudId,
                'enroll_id' => $personIdentifier,
                'punch_time' => $punchDateTime,
                'verify_mode' => $punchType ?: 'fingerprint',
                'in_out_mode' => $changeType,
                'status' => 'processed',
                'message' => "{$actionLabel} at " . $punchDateTime->format('h:i:s A') . ' (Tipsoi Auto-Sync)',
                'raw_payload' => json_encode($rawLog),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record BiometricLog during Tipsoi sync: ' . $e->getMessage());
        }
    }
}
