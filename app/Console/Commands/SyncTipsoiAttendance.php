<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;

class SyncTipsoiAttendance extends Command
{
    // Optional --date parameter rakha holo jate chaile nirdishto diner log force-sync kora jay
    protected $signature = 'tipsoi:sync-attendance {--date= : Optional YYYY-MM-DD date to force resync}';
    protected $description = 'Fetch attendance logs from Tipsoi API V2.4 using tipsoi_identifier mapping and update late/present/check_out dynamically';

    public function handle()
    {
        // Config othoba .env theke Base URL (e.g. https://api-inovace360.com/api/v1) ebong Token neya
        $apiUrl = rtrim(config('services.tipsoi.base_url') ?: env('TIPSOI_BASE_URL', 'https://api-inovace360.com/api/v1'), '/');
        $apiToken = config('services.tipsoi.api_token') ?: env('TIPSOI_API_TOKEN');

        if (!$apiUrl || !$apiToken) {
            $this->error('Tipsoi Base URL or API Token is missing in .env / config.');
            return 1;
        }

        // Start & End Time নির্ধারণ (PDF V2.4 Recommendation onujayi)
        $forcedDate = $this->option('date');
        if ($forcedDate) {
            $startTime = Carbon::parse($forcedDate)->startOfDay()->format('Y-m-d H:i:s');
        } else {
            // Cache theke previous maximum sync_time neya hobe, na thakle current maser shuru theke
            $startTime = Cache::get('tipsoi_last_sync_time', Carbon::now()->startOfMonth()->format('Y-m-d H:i:s'));
        }

        $endTime = Carbon::now()->format('Y-m-d H:i:s');

        $this->info("Fetching Tipsoi logs from {$startTime} to {$endTime}...");

        $page = 1;
        $lastPage = 1;
        $maxSyncTime = $startTime;
        $syncedCount = 0;

        // Multi-page pagination loop (meta.last_page onujayi)
        do {
            $response = Http::timeout(30)->get("{$apiUrl}/logs", [
                'api_token'       => $apiToken,
                'start'           => $startTime,
                'end'             => $endTime,
                'criteria'        => 'sync_time',
                'order_key'       => 'sync_time',
                'order_direction' => 'asc',
                'per_page'        => 500,
                'page'            => $page,
            ]);

            if ($response->failed()) {
                Log::error('Tipsoi API Sync Failed: ' . $response->body());
                $this->error('Failed to connect to Tipsoi API. Check token or connection.');
                return 1;
            }

            $json = $response->json();
            $logs = $json['data'] ?? [];
            $lastPage = $json['meta']['last_page'] ?? 1;

            if (empty($logs)) {
                break;
            }

            foreach ($logs as $log) {
                $personIdentifier = $log['person_identifier'] ?? null;
                if (!$personIdentifier) {
                    continue;
                }

                // 1. Shudhumatro tipsoi_identifier diye database-er User khoja hobe
                $user = User::where('tipsoi_identifier', $personIdentifier)->first();

                if (!$user) {
                    // User na paileo maxSyncTime track kora hobe
                    if (!empty($log['sync_time']) && Carbon::parse($log['sync_time'])->gt(Carbon::parse($maxSyncTime))) {
                        $maxSyncTime = $log['sync_time'];
                    }
                    continue;
                }

                // 2. logged_time theke asol punch Date ebong Time alada kora
                $loggedDateTime = Carbon::parse($log['logged_time']);
                $date = $loggedDateTime->format('Y-m-d');
                $time = $loggedDateTime->format('H:i:s');

                // 3. Shift-based Late & 10-Minute Grace Period Logic
                $shiftStartTime = $user->shift_type === 'evening' 
                    ? Carbon::parse($date)->setHour(14)->setMinute(0)->setSecond(0) // Evening: 2:00 PM
                    : Carbon::parse($date)->setHour(9)->setMinute(0)->setSecond(0);  // Morning: 9:00 AM

                $graceTime = (clone $shiftStartTime)->addMinutes(10);
                $punchDateTime = Carbon::parse($date . ' ' . $time);

                // Device Identifier key (PDF-e 'device_identifier' othoba 'device identifier' thakte pare)
                $deviceId = $log['device_identifier'] ?? ($log['device identifier'] ?? null);
                $punchType = $log['type'] ?? null; // 'card', 'fingerprint', 'face'
                $syncTime = $log['sync_time'] ?? $endTime;

                // 4. Oi user ebong date-er existing attendance check kora
                $attendance = Attendance::where('user_id', $user->id)
                                        ->where('date', $date)
                                        ->first();

                if (!$attendance) {
                    // Prothom Punch -> Check-IN
                    $status = $punchDateTime->greaterThan($graceTime) ? 'late' : 'present';

                    Attendance::create([
                        'user_id'           => $user->id,
                        'company_id'        => $user->company_id,
                        'person_identifier' => $personIdentifier,
                        'date'              => $date,
                        'check_in'          => $time,
                        'device_identifier' => $deviceId,
                        'punch_type'        => $punchType,
                        'logged_time'       => $log['logged_time'],
                        'sync_time'         => $syncTime,
                        'status'            => $status,
                    ]);
                } else {
                    // Jodi oi diner attendance agei thake
                    $existingCheckIn = Carbon::parse($attendance->date . ' ' . $attendance->check_in);

                    // Case A: Jodi ei punch-ti existing check_in-er cheyeo ager somoyer hoy (Earlier Punch)
                    if ($punchDateTime->lt($existingCheckIn)) {
                        $newStatus = $punchDateTime->greaterThan($graceTime) ? 'late' : 'present';

                        $updateData = [
                            'check_in'  => $time,
                            'status'    => $newStatus,
                            'sync_time' => $syncTime,
                        ];

                        // Ager check_in time-tike check_out hisebe set kora jodi check_out faka thake
                        if (!$attendance->check_out && $existingCheckIn->gt($punchDateTime->copy()->addMinutes(2))) {
                            $updateData['check_out'] = $attendance->check_in;
                            $updateData['working_minutes'] = $punchDateTime->diffInMinutes($existingCheckIn);
                        }

                        $attendance->update($updateData);
                    } 
                    // Case B: Jodi ei punch-ti existing check_in-er porer somoyer hoy -> Check-OUT
                    else {
                        // 2 minute-er beshi parthokko thakle Check-Out hisebe update hobe (Double punch ignore korar jonno)
                        if ($punchDateTime->gt($existingCheckIn->copy()->addMinutes(2))) {
                            $existingCheckOut = $attendance->check_out 
                                ? Carbon::parse($attendance->date . ' ' . $attendance->check_out) 
                                : null;

                            // Shobcheye shesher punch-ti Check-Out hobe
                            if (!$existingCheckOut || $punchDateTime->gte($existingCheckOut)) {
                                $workingMinutes = $existingCheckIn->diffInMinutes($punchDateTime);

                                $attendance->update([
                                    'check_out'       => $time,
                                    'working_minutes' => $workingMinutes,
                                    'sync_time'       => $syncTime,
                                ]);
                            }
                        }
                    }
                }

                // Maximum sync_time update kora
                if (!empty($log['sync_time']) && Carbon::parse($log['sync_time'])->gt(Carbon::parse($maxSyncTime))) {
                    $maxSyncTime = $log['sync_time'];
                }

                $syncedCount++;
            }

            $page++;
        } while ($page <= $lastPage);

        // PDF instruction onujayi maximum sync_time-ti poroborti call-er start hisebe save kora
        if (!$forcedDate && $syncedCount > 0) {
            Cache::put('tipsoi_last_sync_time', $maxSyncTime);
        }

        $this->info("Successfully processed {$syncedCount} punch logs. Last sync time: {$maxSyncTime}");
        return 0;
    }
}