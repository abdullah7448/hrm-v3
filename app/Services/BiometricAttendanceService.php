<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\User;
use Carbon\Carbon;

class BiometricAttendanceService
{
    public static function expectedSecret(): string
    {
        $configured = trim((string) config('services.biometric.ws_secret', ''));
        if ($configured !== '') {
            return $configured;
        }

        $appKey = trim((string) config('app.key', ''));
        if ($appKey === '') {
            $appKey = 'bluhrm-biometric';
        }

        return hash('sha256', $appKey);
    }

    public function findDevice(?string $cloudId, ?string $sn = null): ?BiometricDevice
    {
        $candidates = array_values(array_filter(array_unique([
            trim((string) $cloudId),
            trim((string) $sn),
        ])));

        if (empty($candidates)) {
            return null;
        }

        return BiometricDevice::whereIn('cloud_id', $candidates)
            ->orWhereIn('serial_number', $candidates)
            ->first();
    }

    public function handleDeviceRegister(array $payload, ?string $remoteIp = null): array
    {
        $cloudId = trim((string) ($payload['cloudid'] ?? $payload['cloud_id'] ?? $payload['sn'] ?? ''));
        $sn = trim((string) ($payload['sn'] ?? ''));
        $devInfo = is_array($payload['devinfo'] ?? null) ? $payload['devinfo'] : [];

        $device = $this->findDevice($cloudId, $sn);

        if ($device) {
            $device->update([
                'serial_number' => $sn ?: $device->serial_number,
                'model_name' => $devInfo['modelname'] ?? $device->model_name,
                'firmware_version' => $devInfo['firmware'] ?? $device->firmware_version,
                'mac_address' => $devInfo['mac'] ?? $device->mac_address,
                'ip_address' => $remoteIp ?: $device->ip_address,
                'is_online' => true,
                'last_seen_at' => now(),
                'total_users_on_device' => isset($devInfo['useduser']) ? (int) $devInfo['useduser'] : $device->total_users_on_device,
                'total_logs_on_device' => isset($devInfo['usedlog']) ? (int) $devInfo['usedlog'] : $device->total_logs_on_device,
                'meta' => ! empty($devInfo) ? $devInfo : $device->meta,
            ]);
        } elseif (($cloudId !== '' || $sn !== '') && ! BiometricLog::where('cloud_id', $cloudId ?: $sn)
            ->where('status', 'unregistered_device')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->exists()
        ) {
            $detectedId = $cloudId ?: $sn;
            $modelLabel = $devInfo['modelname'] ?? 'Biometric';
            BiometricLog::create([
                'company_id' => null,
                'biometric_device_id' => null,
                'cloud_id' => $detectedId,
                'enroll_id' => 'DEVICE',
                'punch_time' => now(),
                'verify_mode' => 'handshake',
                'in_out_mode' => 'auto',
                'status' => 'unregistered_device',
                'message' => "{$modelLabel} device connected with Cloud ID / SN '{$detectedId}'. Add this Cloud ID in the Devices tab to accept punches.",
                'raw_payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
        }

        return [
            'registered' => (bool) $device,
            'device_id' => $device?->id,
            'device_name' => $device?->name,
            'cloud_id' => $cloudId ?: $sn,
            'cloudtime' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function handleDeviceOffline(?string $cloudId, ?string $sn = null): void
    {
        $device = $this->findDevice($cloudId, $sn);
        if ($device) {
            $device->update(['is_online' => false]);
        }
    }

    public function handlePunchRecords(array $payload, ?string $remoteIp = null): array
    {
        $cloudId = trim((string) ($payload['cloudid'] ?? $payload['cloud_id'] ?? $payload['sn'] ?? ''));
        $sn = trim((string) ($payload['sn'] ?? ''));
        $device = $this->findDevice($cloudId, $sn);

        $records = [];
        if (isset($payload['record']) && is_array($payload['record'])) {
            $records = $payload['record'];
        } elseif (isset($payload['records']) && is_array($payload['records'])) {
            $records = $payload['records'];
        } elseif (isset($payload['enrollid']) || isset($payload['enroll_id']) || isset($payload['pin'])) {
            $records = [$payload];
        }

        if ($device) {
            $device->update([
                'is_online' => true,
                'last_seen_at' => now(),
                'last_punch_at' => now(),
                'ip_address' => $remoteIp ?: $device->ip_address,
                'serial_number' => $sn ?: $device->serial_number,
            ]);
        }

        $processed = 0;
        $unmatched = 0;
        $duplicates = 0;
        $logs = [];

        foreach ($records as $rec) {
            if (! is_array($rec)) {
                continue;
            }

            $enrollId = trim((string) ($rec['enrollid'] ?? $rec['enroll_id'] ?? $rec['user_id'] ?? $rec['pin'] ?? ''));
            if ($enrollId === '') {
                continue;
            }

            $rawTime = $rec['time'] ?? $rec['punch_time'] ?? $rec['logged_time'] ?? now()->format('Y-m-d H:i:s');
            try {
                $punchTime = Carbon::parse($rawTime);
            } catch (\Throwable) {
                $punchTime = now();
            }

            $verifyMode = $this->mapVerifyMode($rec['mode'] ?? $rec['verify'] ?? $rec['punch_type'] ?? null);
            $inOutMode = $this->mapInOutMode($rec['inout'] ?? $rec['status'] ?? null);
            $rawJson = json_encode($rec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            if (! $device || ! $device->is_active) {
                $unmatched++;
                $logs[] = BiometricLog::create([
                    'company_id' => $device?->company_id,
                    'biometric_device_id' => $device?->id,
                    'cloud_id' => $cloudId ?: $sn,
                    'enroll_id' => $enrollId,
                    'punch_time' => $punchTime,
                    'verify_mode' => $verifyMode,
                    'in_out_mode' => $inOutMode,
                    'status' => 'unregistered_device',
                    'message' => $device
                        ? "Device '{$device->name}' is inactive."
                        : "Unregistered device Cloud ID / SN: " . ($cloudId ?: $sn ?: 'unknown'),
                    'raw_payload' => $rawJson,
                ]);
                continue;
            }

            $user = $this->findCompanyEmployee($device->company_id, $enrollId);

            if (! $user) {
                $unmatched++;
                $logs[] = BiometricLog::create([
                    'company_id' => $device->company_id,
                    'biometric_device_id' => $device->id,
                    'cloud_id' => $device->cloud_id,
                    'enroll_id' => $enrollId,
                    'punch_time' => $punchTime,
                    'verify_mode' => $verifyMode,
                    'in_out_mode' => $inOutMode,
                    'status' => 'unmatched_user',
                    'message' => "No employee found in this company with Enroll ID '{$enrollId}'. Map this ID in Employee Mapping.",
                    'raw_payload' => $rawJson,
                ]);
                continue;
            }

            $outcome = $this->recordAttendanceForUser($user, $device, $punchTime, $enrollId, $verifyMode, $remoteIp);

            if ($outcome['status'] === 'ignored_duplicate') {
                $duplicates++;
            } else {
                $processed++;
            }

            $logs[] = BiometricLog::create([
                'company_id' => $device->company_id,
                'biometric_device_id' => $device->id,
                'user_id' => $user->id,
                'cloud_id' => $device->cloud_id,
                'enroll_id' => $enrollId,
                'punch_time' => $punchTime,
                'verify_mode' => $verifyMode,
                'in_out_mode' => $inOutMode,
                'status' => $outcome['status'],
                'message' => $outcome['message'],
                'raw_payload' => $rawJson,
            ]);
        }

        return [
            'status' => true,
            'count' => count($records),
            'processed' => $processed,
            'unmatched' => $unmatched,
            'duplicates' => $duplicates,
            'cloudtime' => now()->format('Y-m-d H:i:s'),
            'log_ids' => collect($logs)->pluck('id')->all(),
        ];
    }

    public function reprocessLog(BiometricLog $log): array
    {
        $device = $log->device ?: $this->findDevice($log->cloud_id);
        if (! $device) {
            return [
                'success' => false,
                'message' => "Device with Cloud ID '{$log->cloud_id}' is still not registered.",
            ];
        }

        $user = $this->findCompanyEmployee($device->company_id, $log->enroll_id);
        if (! $user) {
            return [
                'success' => false,
                'message' => "No employee mapped to Enroll ID '{$log->enroll_id}' in this company yet.",
            ];
        }

        $outcome = $this->recordAttendanceForUser(
            $user,
            $device,
            Carbon::parse($log->punch_time),
            $log->enroll_id,
            $log->verify_mode ?: 'fingerprint',
            $device->ip_address
        );

        $log->update([
            'company_id' => $device->company_id,
            'biometric_device_id' => $device->id,
            'user_id' => $user->id,
            'status' => $outcome['status'],
            'message' => 'Reprocessed: ' . $outcome['message'],
        ]);

        return [
            'success' => true,
            'message' => $outcome['message'],
        ];
    }

    public function findCompanyEmployee(int $companyId, string $enrollId): ?User
    {
        return User::where('company_id', $companyId)
            ->where(function ($q) use ($enrollId) {
                $q->where('tipsoi_identifier', $enrollId)
                    ->orWhere('emp_id', $enrollId)
                    ->orWhere('emp_id', 'EMP-' . $enrollId)
                    ->orWhere('rfid', $enrollId);
            })
            ->first();
    }

    protected function recordAttendanceForUser(
        User $user,
        BiometricDevice $device,
        Carbon $punchTime,
        string $enrollId,
        string $verifyMode,
        ?string $remoteIp
    ): array {
        $date = $punchTime->format('Y-m-d');
        $time = $punchTime->format('H:i:s');
        $displayTime = $punchTime->format('h:i A');

        $shiftHour = match ($user->shift_type) {
            'evening' => 14,
            'night' => 22,
            default => 9,
        };

        $shiftStartTime = Carbon::parse($date)->setHour($shiftHour)->setMinute(0)->setSecond(0);
        $graceTime = (clone $shiftStartTime)->addMinutes(10);

        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $date)
            ->first();

        if (! $attendance) {
            $status = $punchTime->greaterThan($graceTime) ? 'late' : 'present';

            Attendance::create([
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'person_identifier' => $enrollId,
                'date' => $date,
                'check_in' => $time,
                'device_identifier' => $device->cloud_id,
                'punch_type' => $verifyMode,
                'logged_time' => $punchTime->format('Y-m-d H:i:s'),
                'sync_time' => now()->format('Y-m-d H:i:s'),
                'ip_address' => $remoteIp ?: $device->ip_address,
                'status' => $status,
            ]);

            app(TelegramAttendanceService::class)->sendPunchNotification($user, 'check_in', $punchTime, [
                'status' => $status,
                'verify_mode' => $verifyMode,
            ]);

            return [
                'status' => 'processed',
                'message' => "Check-In recorded for {$user->name} at {$displayTime} (" . ucfirst($status) . ").",
            ];
        }

        $existingCheckIn = Carbon::parse($attendance->date . ' ' . $attendance->check_in);

        // Case A: Punch earlier than existing check-in
        if ($punchTime->lt($existingCheckIn)) {
            $newStatus = $punchTime->greaterThan($graceTime) ? 'late' : 'present';
            $updateData = [
                'check_in' => $time,
                'status' => $newStatus,
                'sync_time' => now()->format('Y-m-d H:i:s'),
                'device_identifier' => $device->cloud_id,
            ];

            if (! $attendance->check_out && $existingCheckIn->gt($punchTime->copy()->addMinutes(2))) {
                $updateData['check_out'] = $attendance->check_in;
                $updateData['working_minutes'] = (int) round($punchTime->diffInMinutes($existingCheckIn));
            }

            $attendance->update($updateData);

            app(TelegramAttendanceService::class)->sendPunchNotification($user, 'check_in', $punchTime, [
                'status' => $newStatus,
                'verify_mode' => $verifyMode,
            ]);

            return [
                'status' => 'processed',
                'message' => "Updated earlier Check-In for {$user->name} to {$displayTime}.",
            ];
        }

        // Case B: Duplicate punch within 2 minutes of check-in
        if ($punchTime->lte($existingCheckIn->copy()->addMinutes(2))) {
            return [
                'status' => 'ignored_duplicate',
                'message' => "Ignored duplicate punch for {$user->name} within 2 minutes of Check-In.",
            ];
        }

        // Case C: Later punch -> Check-Out
        $existingCheckOut = $attendance->check_out
            ? Carbon::parse($attendance->date . ' ' . $attendance->check_out)
            : null;

        if (! $existingCheckOut || $punchTime->gte($existingCheckOut)) {
            $workingMinutes = (int) round($existingCheckIn->diffInMinutes($punchTime));

            $attendance->update([
                'check_out' => $time,
                'working_minutes' => $workingMinutes,
                'sync_time' => now()->format('Y-m-d H:i:s'),
                'device_identifier' => $device->cloud_id,
            ]);

            app(TelegramAttendanceService::class)->sendPunchNotification($user, 'check_out', $punchTime, [
                'working_minutes' => $workingMinutes,
                'verify_mode' => $verifyMode,
            ]);

            return [
                'status' => 'processed',
                'message' => "Check-Out recorded for {$user->name} at {$displayTime} ({$workingMinutes} mins).",
            ];
        }

        return [
            'status' => 'ignored_duplicate',
            'message' => "Intermediate punch for {$user->name} at {$displayTime} kept existing later Check-Out.",
        ];
    }

    protected function mapVerifyMode($mode): string
    {
        if (is_string($mode) && ! is_numeric($mode) && trim($mode) !== '') {
            $m = strtolower(trim($mode));
            if (str_contains($m, 'fp') || str_contains($m, 'finger')) return 'fingerprint';
            if (str_contains($m, 'face')) return 'face';
            if (str_contains($m, 'card') || str_contains($m, 'rfid')) return 'card';
            if (str_contains($m, 'pwd') || str_contains($m, 'pass')) return 'password';
            return $m;
        }

        $num = is_numeric($mode) ? (int) $mode : -1;

        return match (true) {
            $num >= 0 && $num <= 9 => 'fingerprint',
            $num === 10 => 'password',
            $num === 11 => 'card',
            $num === 15 || ($num >= 20 && $num <= 27) => 'face',
            default => 'fingerprint',
        };
    }

    protected function mapInOutMode($inout): string
    {
        if (is_string($inout) && trim($inout) !== '' && ! is_numeric($inout)) {
            $v = strtolower(trim($inout));
            if (str_contains($v, 'off') || str_contains($v, 'out')) return 'check_out';
            if (str_contains($v, 'on') || str_contains($v, 'in')) return 'check_in';
        }

        return match ((string) $inout) {
            '0' => 'check_in',
            '1' => 'check_out',
            default => 'auto',
        };
    }
}
