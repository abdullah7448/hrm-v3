<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'in_time',
        'out_time',
        'grace_minutes',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'grace_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employees()
    {
        return $this->hasMany(User::class, 'shift_id');
    }

    public function isOvernight(): bool
    {
        return strcmp((string) $this->out_time, (string) $this->in_time) <= 0;
    }

    /**
     * Resolve effective shift schedule for a user (assigned Shift row with legacy shift_type fallback).
     */
    public static function resolveScheduleForUser(User $user): array
    {
        $shift = $user->relationLoaded('shift') ? $user->shift : $user->shift()->first();

        if ($shift) {
            $inTime = self::normalizeTimeString($shift->in_time, '09:00:00');
            $outTime = self::normalizeTimeString($shift->out_time, '18:00:00');

            return [
                'id' => $shift->id,
                'name' => $shift->name,
                'in_time' => $inTime,
                'out_time' => $outTime,
                'grace_minutes' => max(0, (int) $shift->grace_minutes),
                'is_overnight' => strcmp($outTime, $inTime) <= 0,
            ];
        }

        $legacy = strtolower(trim((string) ($user->shift_type ?: 'morning')));

        return match ($legacy) {
            'evening' => [
                'id' => null,
                'name' => 'Evening Shift',
                'in_time' => '14:00:00',
                'out_time' => '23:00:00',
                'grace_minutes' => 10,
                'is_overnight' => false,
            ],
            'night' => [
                'id' => null,
                'name' => 'Night Shift',
                'in_time' => '22:00:00',
                'out_time' => '06:00:00',
                'grace_minutes' => 10,
                'is_overnight' => true,
            ],
            default => [
                'id' => null,
                'name' => 'Morning Shift',
                'in_time' => '09:00:00',
                'out_time' => '18:00:00',
                'grace_minutes' => 10,
                'is_overnight' => false,
            ],
        };
    }

    /**
     * Determine check-in status ('present' vs 'late') using the user's assigned Shift + grace minutes.
     */
    public static function determineCheckInStatus(User $user, Carbon $punchTime, ?string $date = null): string
    {
        $schedule = self::resolveScheduleForUser($user);
        $targetDate = $date ?: $punchTime->format('Y-m-d');

        $shiftStart = Carbon::parse($targetDate . ' ' . $schedule['in_time']);
        $graceDeadline = $shiftStart->copy()->addMinutes($schedule['grace_minutes']);

        return $punchTime->greaterThan($graceDeadline) ? 'late' : 'present';
    }

    /**
     * Evaluate actual check-in & check-out against a shift schedule to compute Late, Early Out & Overtime.
     */
    public static function evaluateAttendance(
        array $schedule,
        string $date,
        ?string $checkIn,
        ?string $checkOut
    ): array {
        $inTime = self::normalizeTimeString($schedule['in_time'] ?? '09:00:00', '09:00:00');
        $outTime = self::normalizeTimeString($schedule['out_time'] ?? '18:00:00', '18:00:00');
        $graceMinutes = max(0, (int) ($schedule['grace_minutes'] ?? 10));
        $isOvernight = (bool) ($schedule['is_overnight'] ?? (strcmp($outTime, $inTime) <= 0));

        $shiftStart = Carbon::parse($date . ' ' . $inTime);
        $graceDeadline = $shiftStart->copy()->addMinutes($graceMinutes);
        $shiftEnd = Carbon::parse($date . ' ' . $outTime);
        if ($isOvernight) {
            $shiftEnd->addDay();
        }

        $lateMinutes = 0;
        $checkInCarbon = null;
        if ($checkIn) {
            $checkInCarbon = Carbon::parse($date . ' ' . self::normalizeTimeString($checkIn, '00:00:00'));
            if ($checkInCarbon->greaterThan($graceDeadline)) {
                $lateMinutes = (int) round(abs($shiftStart->diffInMinutes($checkInCarbon)));
            }
        }

        $earlyOutMinutes = 0;
        $overtimeMinutes = 0;
        $outStatus = null;

        if ($checkOut) {
            $checkOutCarbon = Carbon::parse($date . ' ' . self::normalizeTimeString($checkOut, '00:00:00'));
            if ($isOvernight && $checkInCarbon && $checkOutCarbon->lt($checkInCarbon)) {
                $checkOutCarbon->addDay();
            }

            if ($checkOutCarbon->lt($shiftEnd)) {
                $diff = (int) round(abs($checkOutCarbon->diffInMinutes($shiftEnd)));
                if ($diff >= 1) {
                    $earlyOutMinutes = $diff;
                    $outStatus = 'early_out';
                } else {
                    $outStatus = 'on_time';
                }
            } elseif ($checkOutCarbon->gt($shiftEnd)) {
                $diff = (int) round(abs($shiftEnd->diffInMinutes($checkOutCarbon)));
                if ($diff >= 1) {
                    $overtimeMinutes = $diff;
                    $outStatus = 'overtime';
                } else {
                    $outStatus = 'on_time';
                }
            } else {
                $outStatus = 'on_time';
            }
        }

        return [
            'shift_id' => $schedule['id'] ?? null,
            'shift_name' => $schedule['name'] ?? 'Morning Shift',
            'shift_in_time' => $inTime,
            'shift_out_time' => $outTime,
            'shift_grace_minutes' => $graceMinutes,
            'late_minutes' => $lateMinutes,
            'early_out_minutes' => $earlyOutMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'out_status' => $outStatus,
        ];
    }

    /**
     * Derive a legacy shift_type value ('morning'|'evening'|'night') from a Shift so older consumers keep working.
     */
    public static function inferLegacyShiftType(Shift $shift): string
    {
        $name = strtolower($shift->name);
        if (str_contains($name, 'night')) {
            return 'night';
        }
        if (str_contains($name, 'evening')) {
            return 'evening';
        }
        if (str_contains($name, 'morning')) {
            return 'morning';
        }

        $hour = (int) substr((string) $shift->in_time, 0, 2);
        if ($hour >= 20 || $hour < 5) {
            return 'night';
        }
        if ($hour >= 13) {
            return 'evening';
        }

        return 'morning';
    }

    public static function normalizeTimeString(?string $time, string $fallback = '09:00:00'): string
    {
        $clean = trim((string) $time);
        if ($clean === '') {
            return $fallback;
        }
        if (preg_match('/^\d{1,2}:\d{2}$/', $clean)) {
            [$h, $m] = explode(':', $clean);
            return sprintf('%02d:%02d:00', (int) $h, (int) $m);
        }
        if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $clean)) {
            [$h, $m, $s] = explode(':', $clean);
            return sprintf('%02d:%02d:%02d', (int) $h, (int) $m, (int) $s);
        }

        try {
            return Carbon::parse($clean)->format('H:i:s');
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
