<?php

namespace App\Http\Controllers;

use App\Models\KpiDailyReport;
use App\Models\KpiMonthlyReview;
use App\Models\KpiTemplate;
use App\Models\User;
use App\Services\Kpi\KpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class KpiController extends Controller
{
    /** How many days back an employee may submit or edit a daily report. */
    private const EMPLOYEE_BACKFILL_DAYS = 7;

    public function __construct(private KpiService $kpi)
    {
    }

    // =========================================================
    // EMPLOYEE: own KPI only
    // =========================================================

    public function myKpi(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $month = $this->parseMonth($request->input('month'));
        $this->kpi->ensureDefaults((int) $user->company_id);

        $template = $user->kpiTemplate;

        return Inertia::render('Employee/Kpi/Index', [
            'kpi' => $this->kpi->evaluateWithRank($user, $month),
            'template' => $template?->only('id', 'name', 'input_mode', 'fields'),
            'reports' => $this->monthReports($user, $month),
            'month' => $month->format('Y-m'),
            'today' => Carbon::today()->toDateString(),
            'minDate' => Carbon::today()->subDays(self::EMPLOYEE_BACKFILL_DAYS)->toDateString(),
        ]);
    }

    public function storeReport(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $template = $user->kpiTemplate;

        abort_if(! $template || $template->isManagerRated(), 422, 'Your role has no daily KPI report.');

        $rules = [
            'date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.Carbon::today()->subDays(self::EMPLOYEE_BACKFILL_DAYS)->toDateString()],
        ];
        foreach ($template->fields as $f) {
            $rules['data.'.$f['key']] = ['nullable', 'numeric', 'min:0', 'max:100000000'];
        }
        $validated = $request->validate($rules);

        $data = [];
        foreach ($template->fields as $f) {
            $data[$f['key']] = (float) ($validated['data'][$f['key']] ?? 0);
        }

        KpiDailyReport::updateOrCreate(
            ['user_id' => $user->id, 'date' => $validated['date']],
            ['company_id' => $user->company_id, 'kpi_template_id' => $template->id, 'data' => $data]
        );

        return back()->with('success', 'Daily KPI report saved. Your KPI is updated.');
    }

    public function destroyReport(KpiDailyReport $report)
    {
        abort_unless((int) $report->user_id === (int) Auth::id(), 403);
        abort_if($report->date->lt(Carbon::today()->subDays(self::EMPLOYEE_BACKFILL_DAYS)), 422, 'This report is locked.');

        $report->delete();

        return back()->with('success', 'Report deleted.');
    }

    // =========================================================
    // ADMIN: every employee of the company
    // =========================================================

    public function index(Request $request)
    {
        $companyId = (int) $this->getActiveCompanyId();
        $month = $this->parseMonth($request->input('month'));

        return Inertia::render('Admin/Kpi/Index', [
            'rows' => $this->kpi->companyReport($companyId, $month),
            'templates' => $this->kpi->templates($companyId)->map->only('id', 'name', 'input_mode'),
            'month' => $month->format('Y-m'),
            'month_name' => $month->format('F Y'),
        ]);
    }

    public function show(Request $request, User $employee)
    {
        $this->ensureSameCompany($employee);
        $month = $this->parseMonth($request->input('month'));

        $review = KpiMonthlyReview::where('user_id', $employee->id)->where('month', $month->format('Y-m'))->first();

        return Inertia::render('Admin/Kpi/Show', [
            'kpi' => $this->kpi->evaluateWithRank($employee, $month),
            'template' => $employee->kpiTemplate?->only('id', 'name', 'input_mode', 'fields'),
            'reports' => $this->monthReports($employee, $month),
            'review' => $review?->only('ratings', 'note', 'on_leave'),
            'month' => $month->format('Y-m'),
        ]);
    }

    public function assignTemplate(Request $request, User $employee)
    {
        $this->ensureSameCompany($employee);

        $data = $request->validate(['kpi_template_id' => 'nullable|integer']);
        $templateId = $data['kpi_template_id'] ?? null;

        if ($templateId) {
            KpiTemplate::where('company_id', $this->getActiveCompanyId())->findOrFail($templateId);
        }

        $employee->update(['kpi_template_id' => $templateId]);

        return back()->with('success', 'KPI role updated for '.$employee->name.'.');
    }

    public function saveReview(Request $request, User $employee)
    {
        $this->ensureSameCompany($employee);

        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'ratings' => 'nullable|array',
            'ratings.*' => 'nullable|integer|min:1|max:5',
            'note' => 'nullable|string|max:2000',
            'on_leave' => 'boolean',
        ]);

        KpiMonthlyReview::updateOrCreate(
            ['user_id' => $employee->id, 'month' => $data['month']],
            [
                'company_id' => $employee->company_id,
                'ratings' => $data['ratings'] ?? null,
                'note' => $data['note'] ?? null,
                'on_leave' => $data['on_leave'] ?? false,
                'reviewed_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Review saved. KPI recalculated.');
    }

    public function settings()
    {
        $companyId = (int) $this->getActiveCompanyId();

        return Inertia::render('Admin/Kpi/Settings', [
            'rules' => $this->kpi->settings($companyId)->rules,
            'templates' => $this->kpi->templates($companyId),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $companyId = (int) $this->getActiveCompanyId();

        $request->validate([
            'rules.attendance.*.target' => 'required|numeric|min:0',
            'rules.attendance.*.points' => 'required|numeric|min:0|max:100',
            'rules.weights.attendance' => 'required|numeric|min:0|max:100',
            'rules.weights.performance' => 'required|numeric|min:0|max:100',
            'rules.min_work_days' => 'required|integer|min:0|max:31',
            'rules.grades' => 'required|array|min:1',
            'rules.grades.*.min' => 'required|numeric|min:0|max:100',
            'rules.grades.*.label' => 'required|string|max:50',
            'rules.weekly_off' => 'present|array',
            'rules.weekly_off.*' => 'integer|min:0|max:6',
            'rules.tasks.share' => 'required|numeric|min:0|max:100',
            'rules.tasks.metrics.*.target' => 'required|numeric|gt:0',
            'rules.tasks.metrics.*.points' => 'required|numeric|min:0|max:100',
            'templates' => 'required|array',
            'templates.*.id' => 'required|integer',
            'templates.*.metrics' => 'required|array',
            'templates.*.metrics.*.target' => 'required|numeric|gt:0',
            'templates.*.metrics.*.points' => 'required|numeric|min:0|max:100',
        ]);

        $in = $request->input('rules');
        if ((float) $in['weights']['attendance'] + (float) $in['weights']['performance'] != 100) {
            return back()->withErrors(['rules.weights' => 'Attendance and performance weights must add up to 100.']);
        }

        // Only numbers/labels are editable; formulas and field definitions stay as defined.
        $setting = $this->kpi->settings($companyId);
        $rules = $setting->rules;
        foreach ($rules['attendance'] as $key => &$rule) {
            $rule['target'] = (float) $in['attendance'][$key]['target'];
            $rule['points'] = (float) $in['attendance'][$key]['points'];
        }
        unset($rule);
        $rules['weights'] = ['attendance' => (float) $in['weights']['attendance'], 'performance' => (float) $in['weights']['performance']];
        $rules['min_work_days'] = (int) $in['min_work_days'];
        $rules['grades'] = collect($in['grades'])->map(fn ($g) => ['min' => (float) $g['min'], 'label' => $g['label']])->sortByDesc('min')->values()->all();
        $rules['weekly_off'] = array_values(array_map('intval', $in['weekly_off']));
        $rules['tasks']['share'] = (float) $in['tasks']['share'];
        foreach ($rules['tasks']['metrics'] as $key => &$rule) {
            if (isset($in['tasks']['metrics'][$key])) {
                $rule['target'] = (float) $in['tasks']['metrics'][$key]['target'];
                $rule['points'] = (float) $in['tasks']['metrics'][$key]['points'];
            }
        }
        unset($rule);
        $setting->update(['rules' => $rules]);

        $templates = KpiTemplate::where('company_id', $companyId)->get()->keyBy('id');
        foreach ($request->input('templates') as $t) {
            $template = $templates->get($t['id']);
            if (! $template) {
                continue;
            }
            $metrics = $template->metrics;
            foreach ($metrics as $i => &$m) {
                if (isset($t['metrics'][$i])) {
                    $m['target'] = (float) $t['metrics'][$i]['target'];
                    $m['points'] = (float) $t['metrics'][$i]['points'];
                }
            }
            unset($m);
            $template->update(['metrics' => $metrics]);
        }

        return back()->with('success', 'KPI rules saved. All scores use the new rules.');
    }

    // =========================================================

    private function monthReports(User $user, Carbon $month)
    {
        return KpiDailyReport::where('user_id', $user->id)
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->get(['id', 'date', 'data']);
    }

    private function ensureSameCompany(User $employee): void
    {
        abort_unless((int) $employee->company_id === (int) $this->getActiveCompanyId(), 403);
    }

    private function parseMonth(?string $value): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('!Y-m', $value)->startOfMonth() : Carbon::today()->startOfMonth();
        } catch (\Throwable $e) {
            return Carbon::today()->startOfMonth();
        }
    }
}
