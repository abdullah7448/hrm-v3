<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Calculates an employee's monthly performance score (0-100) from real data.
 *
 * Factors (weights):
 *   tasks      40  -> 60% completion rate + 40% on-time submission rate
 *   attendance 25  -> present days (late days count half) / working days
 *   updates    15  -> days with a work update / working days
 *   rating     20  -> average admin review rating (1-5)
 *
 * A factor with no data for the month (e.g. no tasks, no rated tasks) is left
 * out and the remaining weights are re-normalised, so nobody is punished for
 * something that never applied to them.
 */
class PerformanceScoreService
{
    public const WEIGHTS = [
        'tasks' => 40,
        'attendance' => 25,
        'updates' => 15,
        'rating' => 20,
    ];

    /** Weekly off days (Carbon day-of-week constants). */
    public const WEEKLY_OFF = [Carbon::FRIDAY];

    public function calculate(User $user, Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $end = $monthEnd->isFuture() ? Carbon::today() : $monthEnd->copy()->startOfDay();

        $workingDays = $this->workingDays($user, $start, $end);

        $factors = [
            'tasks' => $this->taskFactor($user, $start, $monthEnd),
            'attendance' => $this->attendanceFactor($user, $start, $end, $workingDays),
            'updates' => $this->updatesFactor($user, $start, $end, $workingDays),
            'rating' => $this->ratingFactor($user, $start, $monthEnd),
        ];

        $weighted = 0;
        $weightUsed = 0;
        foreach ($factors as $key => &$factor) {
            $factor['weight'] = self::WEIGHTS[$key];
            if ($factor['score'] !== null) {
                $weighted += $factor['score'] * self::WEIGHTS[$key];
                $weightUsed += self::WEIGHTS[$key];
            }
        }
        unset($factor);

        // Factor scores are 0..1; the total is reported on a 0..100 scale (grades use 90/75/60).
        $total = $weightUsed > 0 ? round($weighted / $weightUsed * 100, 1) : null;

        return [
            'month' => $start->format('Y-m'),
            'month_name' => $start->format('F Y'),
            'total' => $total,
            'grade' => $this->grade($total),
            'factors' => $factors,
        ];
    }

    /** Targets used to mark each KPI as met / near / missed. */
    public const KPI_TARGETS = [
        'completion_rate' => 90,   // %
        'on_time_rate' => 85,      // %
        'weighted_completion' => 90, // %
        'avg_rating' => 4.0,       // out of 5
        'avg_turnaround_days' => 3, // lower is better
        'overdue_open' => 0,       // lower is better
    ];

    /**
     * Task KPIs generated from the employee's own admin-assigned tasks for the month.
     * Each KPI: key, label, value, unit, target, status (met|near|missed|none), detail.
     */
    public function taskKpis(User $user, Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $tasks = Task::where('assigned_to', $user->id)
            ->where('source', 'assigned')
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
                  ->orWhere(function ($q2) use ($start, $end) {
                      $q2->whereNull('due_date')->whereBetween('created_at', [$start, $end]);
                  });
            })
            ->get();

        $countable = $tasks->filter(fn (Task $t) => $t->isDone() || ! $t->due_date || $t->due_date->lte(Carbon::today()));
        $done = $countable->filter->isDone();
        $weight = fn (Task $t) => ['high' => 3, 'medium' => 2, 'low' => 1][$t->priority] ?? 2;

        $totalCount = $countable->count();
        $doneCount = $done->count();
        $onTime = $done->filter(fn (Task $t) => ! $t->due_date || ! $t->submitted_at || $t->submitted_at->lte($t->due_date->copy()->endOfDay()))->count();
        $totalWeight = $countable->sum($weight);
        $doneWeight = $done->sum($weight);
        $overdue = $tasks->filter(fn (Task $t) => $t->is_overdue)->count();
        $ratings = $tasks->whereNotNull('rating')->pluck('rating');
        $turnaround = $done->filter(fn (Task $t) => $t->submitted_at)
            ->map(fn (Task $t) => $t->created_at->diffInHours($t->submitted_at) / 24);

        $t = self::KPI_TARGETS;

        return [
            $this->kpi('completion_rate', 'Task Completion', $totalCount ? round($doneCount / $totalCount * 100) : null, '%', $t['completion_rate'], true,
                $totalCount ? "{$doneCount} of {$totalCount} due tasks done" : 'No due tasks'),
            $this->kpi('on_time_rate', 'On-time Delivery', $doneCount ? round($onTime / $doneCount * 100) : null, '%', $t['on_time_rate'], true,
                $doneCount ? "{$onTime} of {$doneCount} submitted on time" : 'Nothing submitted yet'),
            $this->kpi('weighted_completion', 'Priority-weighted Completion', $totalWeight ? round($doneWeight / $totalWeight * 100) : null, '%', $t['weighted_completion'], true,
                'High-priority tasks count 3x, medium 2x, low 1x'),
            $this->kpi('avg_rating', 'Average Review Rating', $ratings->isNotEmpty() ? round($ratings->avg(), 1) : null, '/5', $t['avg_rating'], true,
                $ratings->isNotEmpty() ? $ratings->count().' reviewed task(s)' : 'No reviews yet'),
            $this->kpi('avg_turnaround_days', 'Avg Turnaround', $turnaround->isNotEmpty() ? round($turnaround->avg(), 1) : null, ' days', $t['avg_turnaround_days'], false,
                'Average time from task creation to submission'),
            $this->kpi('overdue_open', 'Overdue Open Tasks', $tasks->isEmpty() ? null : $overdue, '', $t['overdue_open'], false,
                $overdue ? 'Past due and not submitted' : 'Nothing overdue'),
        ];
    }

    private function kpi(string $key, string $label, $value, string $unit, $target, bool $higherIsBetter, string $detail): array
    {
        $status = 'none';
        if ($value !== null) {
            $met = $higherIsBetter ? $value >= $target : $value <= $target;
            $near = $higherIsBetter ? $value >= $target * 0.8 : $value <= $target * 1.5;
            $status = $met ? 'met' : ($near ? 'near' : 'missed');
        }

        return compact('key', 'label', 'value', 'unit', 'target', 'status', 'detail') + ['higher_is_better' => $higherIsBetter];
    }

    private function grade(?float $total): string
    {
        return match (true) {
            $total === null => 'No data',
            $total >= 90 => 'Excellent',
            $total >= 75 => 'Good',
            $total >= 60 => 'Average',
            default => 'Needs improvement',
        };
    }

    /** Working days from $start..$end, minus weekly offs and approved leave days. */
    private function workingDays(User $user, Carbon $start, Carbon $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }

        $leaveDates = [];
        Leave::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->get()
            ->each(function ($leave) use (&$leaveDates) {
                foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $d) {
                    $leaveDates[$d->toDateString()] = true;
                }
            });

        $days = 0;
        foreach (CarbonPeriod::create($start, $end) as $day) {
            if (in_array($day->dayOfWeek, self::WEEKLY_OFF, true) || isset($leaveDates[$day->toDateString()])) {
                continue;
            }
            $days++;
        }

        return $days;
    }

    private function taskFactor(User $user, Carbon $start, Carbon $monthEnd): array
    {
        // Only admin-assigned tasks count; self-added tasks are personal to-dos and cannot inflate the score.
        $tasks = Task::where('assigned_to', $user->id)
            ->where('source', 'assigned')
            ->where(function ($q) use ($start, $monthEnd) {
                $q->whereBetween('due_date', [$start->toDateString(), $monthEnd->toDateString()])
                  ->orWhere(function ($q2) use ($start, $monthEnd) {
                      $q2->whereNull('due_date')->whereBetween('created_at', [$start, $monthEnd]);
                  });
            })
            ->get();

        // Only count tasks that are finished, or already due (future tasks don't hurt yet).
        $countable = $tasks->filter(fn (Task $t) => $t->isDone() || ! $t->due_date || $t->due_date->lte(Carbon::today()));

        $total = $countable->count();
        $done = $countable->filter->isDone();
        $doneCount = $done->count();
        $onTime = $done->filter(fn (Task $t) => ! $t->due_date || ! $t->submitted_at || $t->submitted_at->lte($t->due_date->copy()->endOfDay()))->count();

        $score = null;
        if ($total > 0) {
            $completion = $doneCount / $total;
            $timeliness = $doneCount > 0 ? $onTime / $doneCount : 0;
            $score = 0.6 * $completion + 0.4 * $timeliness;
        }

        return [
            'label' => 'Tasks',
            'score' => $score,
            'percent' => $score === null ? null : round($score * 100),
            'detail' => $total > 0 ? "{$doneCount}/{$total} completed, {$onTime} on time" : 'No tasks this month',
        ];
    }

    private function attendanceFactor(User $user, Carbon $start, Carbon $end, int $workingDays): array
    {
        $score = null;
        $detail = 'No working days yet';

        if ($workingDays > 0) {
            $records = Attendance::where('user_id', $user->id)
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->get();

            $late = $records->where('status', 'late')->count();
            $present = $records->whereIn('status', ['present', 'late'])->count() + 0.5 * $records->where('status', 'half_day')->count();

            $score = max(0, min(1, ($present - 0.5 * $late) / $workingDays));
            $detail = "{$present} present of {$workingDays} working days, {$late} late";
        }

        return [
            'label' => 'Attendance',
            'score' => $score,
            'percent' => $score === null ? null : round($score * 100),
            'detail' => $detail,
        ];
    }

    private function updatesFactor(User $user, Carbon $start, Carbon $end, int $workingDays): array
    {
        $score = null;
        $detail = 'No working days yet';

        if ($workingDays > 0) {
            $days = WorkUpdate::where('user_id', $user->id)
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->distinct()
                ->count('date');

            $score = min(1, $days / $workingDays);
            $detail = "Updates on {$days} of {$workingDays} working days";
        }

        return [
            'label' => 'Daily Updates',
            'score' => $score,
            'percent' => $score === null ? null : round($score * 100),
            'detail' => $detail,
        ];
    }

    private function ratingFactor(User $user, Carbon $start, Carbon $monthEnd): array
    {
        $ratings = Task::where('assigned_to', $user->id)
            ->where('source', 'assigned')
            ->whereNotNull('rating')
            ->whereBetween('reviewed_at', [$start, $monthEnd])
            ->pluck('rating');

        $avg = $ratings->isNotEmpty() ? $ratings->avg() : null;
        $score = $avg === null ? null : $avg / 5;

        return [
            'label' => 'Review Rating',
            'score' => $score,
            'percent' => $score === null ? null : round($score * 100),
            'detail' => $avg === null ? 'No reviewed tasks' : round($avg, 1).' / 5 avg from '.$ratings->count().' review(s)',
        ];
    }
}
