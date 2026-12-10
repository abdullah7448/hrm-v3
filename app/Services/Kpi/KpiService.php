<?php

namespace App\Services\Kpi;

use App\Models\Attendance;
use App\Models\KpiDailyReport;
use App\Models\KpiMonthlyReview;
use App\Models\KpiSetting;
use App\Models\KpiTemplate;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Monthly KPI engine, following the rules of the KPI report sheet:
 *
 *   points(metric)    = min(actual / target, 1) * points
 *   Attendance score  = sum of attendance metric points (out of 100)
 *   Performance score = sum of the employee's template metric points (out of 100)
 *   Final KPI         = attendance * w_att% + performance * w_perf%
 */
class KpiService
{
    public function settings(int $companyId): KpiSetting
    {
        $this->ensureDefaults($companyId);

        $setting = KpiSetting::where('company_id', $companyId)->first();

        // Companies seeded before a rule section existed get its defaults added once.
        $rules = $setting->rules;
        $missing = array_diff_key(KpiDefaults::rules(), $rules);
        if ($missing) {
            $setting->update(['rules' => $rules + $missing]);
        }

        return $setting;
    }

    public function templates(int $companyId): Collection
    {
        $this->ensureDefaults($companyId);

        return KpiTemplate::where('company_id', $companyId)->orderBy('sort')->get();
    }

    /** Seed the company's KPI rules and role templates from the defaults, once. */
    public function ensureDefaults(int $companyId): void
    {
        KpiSetting::firstOrCreate(['company_id' => $companyId], ['rules' => KpiDefaults::rules()]);

        foreach (KpiDefaults::templates() as $i => $tpl) {
            KpiTemplate::firstOrCreate(
                ['company_id' => $companyId, 'key' => $tpl['key']],
                $tpl + ['sort' => $i]
            );
        }
    }

    /**
     * Full KPI breakdown for one employee and month.
     */
    public function evaluate(User $user, Carbon $month, ?array $rules = null, ?KpiTemplate $template = null): array
    {
        $companyId = (int) $user->company_id;
        $rules ??= $this->settings($companyId)->rules;
        $template ??= $user->kpiTemplate;

        $start = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $monthKey = $start->format('Y-m');

        $review = KpiMonthlyReview::where('user_id', $user->id)->where('month', $monthKey)->first();

        $attendance = $this->attendance($user, $start, $monthEnd, $rules);
        $performance = $this->performance($user, $template, $start, $monthEnd, $rules, $attendance['present_days'], $review);
        $tasks = $this->tasks($user, $start, $monthEnd, $attendance['present_days'], $rules['tasks'] ?? KpiDefaults::rules()['tasks']);

        // Performance = role metrics blended with tasks & work updates.
        // Whichever side has no data is left out, so a role-only month matches the sheet exactly.
        $roleScore = $performance['score'];
        $share = (float) ($rules['tasks']['share'] ?? 25) / 100;
        $performance['role_score'] = $roleScore;
        $performance['score'] = match (true) {
            $roleScore !== null && $tasks['score'] !== null => round($roleScore * (1 - $share) + $tasks['score'] * $share, 1),
            $roleScore !== null => $roleScore,
            $tasks['score'] !== null => $tasks['score'],
            default => null,
        };
        $performance['blend'] = [
            'role' => $roleScore !== null ? ($tasks['score'] !== null ? 100 - $share * 100 : 100) : 0,
            'tasks' => $tasks['score'] !== null ? ($roleScore !== null ? $share * 100 : 100) : 0,
        ];

        $final = null;
        if ($attendance['score'] !== null && $performance['score'] !== null) {
            $w = $rules['weights'];
            $final = round(($attendance['score'] * $w['attendance'] + $performance['score'] * $w['performance']) / 100, 1);
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'emp_id' => $user->emp_id,
                'designation' => $user->designation,
                'department' => $user->department,
                'photo_url' => $this->photoUrl($user->photo),
            ],
            'month' => $monthKey,
            'month_name' => $start->format('F Y'),
            'template' => $template ? ['id' => $template->id, 'name' => $template->name, 'input_mode' => $template->input_mode] : null,
            'attendance' => $attendance,
            'performance' => $performance,
            'tasks' => $tasks,
            'final' => $final,
            'grade' => $this->grade($final, $rules['grades']),
            'weights' => $rules['weights'],
            'note' => $review?->note,
            'on_leave' => (bool) $review?->on_leave,
            'rank' => null,
            'rank_of' => null,
        ];
    }

    /** Evaluate every active employee of a company, ranked by final KPI score. */
    public function companyReport(int $companyId, Carbon $month): Collection
    {
        $rules = $this->settings($companyId)->rules;
        $templates = $this->templates($companyId)->keyBy('id');

        $rows = User::where('company_id', $companyId)
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Company Admin']))
            ->where(fn ($q) => $q->whereNull('employment_status')->orWhereNotIn('employment_status', ['fired', 'resigned']))
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => $this->evaluate($u, $month, $rules, $templates->get($u->kpi_template_id)));

        return $this->rank($rows);
    }

    /** Sheet rule: rank by final score; people on leave go last without a number. */
    private function rank(Collection $rows): Collection
    {
        $ranked = $rows->filter(fn ($r) => $r['final'] !== null && ! $r['on_leave'])
            ->sortByDesc('final')->values();
        $total = $ranked->count();

        $ranked = $ranked->map(function ($r, $i) use ($total) {
            $r['rank'] = $i + 1;
            $r['rank_of'] = $total;

            return $r;
        });

        $onLeave = $rows->filter(fn ($r) => $r['on_leave'])->map(fn ($r) => ['rank' => 'On leave'] + $r);
        $noScore = $rows->filter(fn ($r) => $r['final'] === null && ! $r['on_leave']);

        return $ranked->concat($onLeave)->concat($noScore)->values();
    }

    /** Rank of one employee among their company (only their own row is returned). */
    public function evaluateWithRank(User $user, Carbon $month): array
    {
        $row = $this->companyReport((int) $user->company_id, $month)->firstWhere('user.id', $user->id);

        return $row ?? $this->evaluate($user, $month);
    }

    // -----------------------------------------------------------------
    // Attendance & discipline
    // -----------------------------------------------------------------

    private function attendance(User $user, Carbon $start, Carbon $monthEnd, array $rules): array
    {
        $from = $start->copy();
        if ($user->joining_date && Carbon::parse($user->joining_date)->gt($from)) {
            $from = Carbon::parse($user->joining_date)->startOfDay();
        }
        $to = $monthEnd->isFuture() ? Carbon::today() : $monthEnd->copy()->startOfDay();

        $scheduled = $this->scheduledDays($user, $from, $to, $rules['weekly_off'] ?? []);

        $records = $scheduled > 0
            ? Attendance::where('user_id', $user->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()
            : collect();

        $present = $records->whereIn('status', ['present', 'late', 'half_day']);
        $presentDays = $present->count();
        $lateDays = $present->where('status', 'late')->count();

        $lateMinutes = 0;
        $hoursTotal = 0;
        $hoursDays = 0;
        foreach ($present as $rec) {
            if ($rec->status === 'late' && $rec->check_in) {
                $shiftStart = Carbon::parse($rec->date)->setTime($user->shift_type === 'evening' ? 14 : 9, 0);
                $lateMinutes += max(0, $shiftStart->diffInMinutes(Carbon::parse($rec->date)->setTimeFromTimeString($rec->check_in), false));
            }

            $minutes = $rec->working_minutes;
            if (! $minutes && $rec->check_in && $rec->check_out) {
                $minutes = Carbon::parse($rec->check_in)->diffInMinutes(Carbon::parse($rec->check_out), false);
            }
            if ($minutes > 0) {
                $hoursTotal += $minutes / 60;
                $hoursDays++;
            }
        }

        $actuals = [
            'attendance_rate' => $scheduled > 0 ? $presentDays / $scheduled : null,
            'on_time_rate' => $presentDays > 0 ? ($presentDays - $lateDays) / $presentDays : null,
            'avg_hours' => $hoursDays > 0 ? $hoursTotal / $hoursDays : null,
        ];

        $metrics = [];
        foreach ($rules['attendance'] as $key => $rule) {
            $metrics[] = $this->scoreMetric($key, $rule, $actuals[$key] ?? null);
        }

        return [
            'score' => $scheduled > 0 ? round(array_sum(array_column($metrics, 'earned')), 1) : null,
            'metrics' => $metrics,
            'scheduled_days' => $scheduled,
            'present_days' => $presentDays,
            'late_days' => $lateDays,
            'late_minutes' => (int) round($lateMinutes),
        ];
    }

    private function scheduledDays(User $user, Carbon $from, Carbon $to, array $weeklyOff): int
    {
        if ($to->lt($from)) {
            return 0;
        }

        $leaveDates = [];
        Leave::where('user_id', $user->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from)
            ->get()
            ->each(function ($leave) use (&$leaveDates) {
                foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $d) {
                    $leaveDates[$d->toDateString()] = true;
                }
            });

        $days = 0;
        foreach (CarbonPeriod::create($from, $to) as $day) {
            if (! in_array($day->dayOfWeek, $weeklyOff) && ! isset($leaveDates[$day->toDateString()])) {
                $days++;
            }
        }

        return $days;
    }

    // -----------------------------------------------------------------
    // Work performance
    // -----------------------------------------------------------------

    private function performance(User $user, ?KpiTemplate $template, Carbon $start, Carbon $monthEnd, array $rules, int $presentDays, ?KpiMonthlyReview $review): array
    {
        $empty = ['score' => null, 'metrics' => [], 'work_days' => 0, 'status' => 'no_template', 'totals' => []];

        if (! $template) {
            return $empty;
        }

        if ($template->isManagerRated()) {
            $ratings = $review?->ratings ?? [];
            $metrics = array_map(fn ($m) => $this->scoreMetric($m['key'], $m, isset($ratings[$m['field']]) ? (float) $ratings[$m['field']] : null), $template->metrics);
            $hasRatings = ! empty(array_filter($ratings, fn ($v) => $v !== null && $v !== ''));

            return [
                'score' => $hasRatings ? round(array_sum(array_column($metrics, 'earned')), 1) : null,
                'metrics' => $metrics,
                'work_days' => $presentDays,
                'status' => $hasRatings ? 'ok' : 'awaiting_rating',
                'totals' => [],
            ];
        }

        $reports = KpiDailyReport::where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $monthEnd->toDateString()])
            ->get();

        $workDays = $reports->count();
        $totals = [];
        foreach ($template->fields as $f) {
            $totals[$f['key']] = $reports->sum(fn ($r) => (float) ($r->data[$f['key']] ?? 0));
        }
        $sum = fn (array $keys) => array_sum(array_map(fn ($k) => $totals[$k] ?? 0, $keys));

        $metrics = [];
        foreach ($template->metrics as $m) {
            $actual = match ($m['type']) {
                'per_day' => $workDays > 0 ? $sum($m['fields']) / $workDays : null,
                'ratio' => $sum($m['den']) > 0 ? $sum($m['num']) / $sum($m['den']) : null,
                'report_days_ratio' => $presentDays > 0 ? $workDays / $presentDays : null,
                default => null,
            };
            $metrics[] = $this->scoreMetric($m['key'], $m, $actual);
        }

        $enough = $workDays >= (int) ($rules['min_work_days'] ?? 0);

        return [
            'score' => $enough && $workDays > 0 ? round(array_sum(array_column($metrics, 'earned')), 1) : null,
            'metrics' => $metrics,
            'work_days' => $workDays,
            'status' => $workDays === 0 ? 'no_reports' : ($enough ? 'ok' : 'not_enough_days'),
            'totals' => $totals,
        ];
    }

    // -----------------------------------------------------------------
    // Tasks & daily work updates
    // -----------------------------------------------------------------

    private function tasks(User $user, Carbon $start, Carbon $monthEnd, int $presentDays, array $rules): array
    {
        // Admin-assigned tasks due this month (or created this month with no due date).
        // Self-added tasks are personal to-dos and never affect the KPI.
        $tasks = Task::where('assigned_to', $user->id)
            ->where('source', 'assigned')
            ->where(function ($q) use ($start, $monthEnd) {
                $q->whereBetween('due_date', [$start->toDateString(), $monthEnd->toDateString()])
                  ->orWhere(fn ($q2) => $q2->whereNull('due_date')->whereBetween('created_at', [$start, $monthEnd]));
            })
            ->get();

        // Tasks not yet due don't count against the employee.
        $countable = $tasks->filter(fn (Task $t) => $t->isDone() || ! $t->due_date || $t->due_date->lte(Carbon::today()));
        $done = $countable->filter->isDone();
        $onTime = $done->filter(fn (Task $t) => ! $t->due_date || ! $t->submitted_at || $t->submitted_at->lte($t->due_date->copy()->endOfDay()));
        $ratings = $tasks->whereNotNull('rating')->pluck('rating');
        $overdue = $tasks->filter(fn (Task $t) => $t->is_overdue)->count();

        $updateDays = WorkUpdate::where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $monthEnd->toDateString()])
            ->distinct()
            ->count('date');

        $actuals = [
            'completion_rate' => $countable->count() > 0 ? $done->count() / $countable->count() : null,
            'on_time_rate' => $done->count() > 0 ? $onTime->count() / $done->count() : null,
            'avg_rating' => $ratings->isNotEmpty() ? (float) $ratings->avg() : null,
            'update_days' => ($presentDays > 0 && ($updateDays > 0 || $countable->count() > 0)) ? min(1, $updateDays / $presentDays) : null,
        ];

        $metrics = [];
        $earned = 0;
        $possible = 0;
        foreach ($rules['metrics'] as $key => $rule) {
            $m = $this->scoreMetric($key, $rule, $actuals[$key] ?? null);
            // A metric with no data (e.g. nothing reviewed yet) is skipped, not scored as zero.
            $m['skipped'] = $m['actual'] === null;
            if (! $m['skipped']) {
                $earned += $m['earned'];
                $possible += $m['points'];
            }
            $metrics[] = $m;
        }

        return [
            'score' => $possible > 0 ? round($earned / $possible * 100, 1) : null,
            'metrics' => $metrics,
            'share' => (float) ($rules['share'] ?? 25),
            'counts' => [
                'assigned' => $tasks->count(),
                'due' => $countable->count(),
                'done' => $done->count(),
                'on_time' => $onTime->count(),
                'overdue' => $overdue,
                'reviewed' => $ratings->count(),
                'update_days' => $updateDays,
            ],
        ];
    }

    // -----------------------------------------------------------------

    private function scoreMetric(string $key, array $rule, ?float $actual): array
    {
        $target = (float) $rule['target'];
        $points = (float) $rule['points'];
        $earned = ($actual !== null && $target > 0) ? min($actual / $target, 1) * $points : 0;

        return [
            'key' => $key,
            'label' => $rule['label'],
            'format' => $rule['format'] ?? 'number',
            'actual' => $actual === null ? null : round($actual, 4),
            'target' => $target,
            'points' => $points,
            'earned' => round($earned, 1),
        ];
    }

    /** Photos are stored as paths on the public disk; full URLs are kept as-is. */
    private function photoUrl(?string $photo): ?string
    {
        if (! $photo) {
            return null;
        }

        return preg_match('#^(https?:)?//|^/#', $photo) ? $photo : '/storage/'.ltrim($photo, '/');
    }

    private function grade(?float $score, array $grades): string
    {
        if ($score === null) {
            return 'Not enough data';
        }

        foreach (collect($grades)->sortByDesc('min') as $g) {
            if ($score >= $g['min']) {
                return $g['label'];
            }
        }

        return 'Warning';
    }
}
