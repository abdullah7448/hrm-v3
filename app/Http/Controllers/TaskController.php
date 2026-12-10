<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use App\Services\PerformanceScoreService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function __construct(private PerformanceScoreService $scores)
    {
    }

    // =========================================================
    // EMPLOYEE SIDE (own account only)
    // =========================================================

    public function myTasks(Request $request)
    {
        $user = Auth::user();
        $month = $this->parseMonth($request->input('month'));

        $tasks = Task::with(['creator:id,name', 'updates' => fn ($q) => $q->limit(5)])
            ->where('assigned_to', $user->id)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'in_progress' THEN 1 WHEN 'submitted' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->limit(200)
            ->get();

        $recentUpdates = WorkUpdate::with('task:id,title')
            ->where('user_id', $user->id)
            ->orderByDesc('date')->orderByDesc('id')
            ->limit(15)
            ->get();

        return Inertia::render('Employee/Tasks/Index', [
            'tasks' => $tasks,
            'recentUpdates' => $recentUpdates,
            'score' => $this->scores->calculate($user, $month),
            'kpis' => $this->scores->taskKpis($user, $month),
            'previousScore' => $this->scores->calculate($user, $month->copy()->subMonthNoOverflow())['total'],
            'month' => $month->format('Y-m'),
            'today' => Carbon::today()->toDateString(),
        ]);
    }

    /** Employee creates their own task. */
    public function storeSelfTask(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'due_date' => 'nullable|date',
            'priority' => 'required|in:low,medium,high',
        ]);

        $user = Auth::user();

        Task::create($data + [
            'company_id' => $this->getActiveCompanyId(),
            'assigned_to' => $user->id,
            'created_by' => $user->id,
            'source' => 'self',
        ]);

        return back()->with('success', 'Task added to your list.');
    }

    /** Employee posts a progress update on a task. */
    public function updateProgress(Request $request, Task $task)
    {
        $this->ensureOwnOpenTask($task);

        $data = $request->validate([
            'content' => 'required|string|max:3000',
            'progress' => 'required|integer|min:0|max:99',
        ]);

        WorkUpdate::create([
            'company_id' => $task->company_id,
            'user_id' => Auth::id(),
            'task_id' => $task->id,
            'date' => Carbon::today()->toDateString(),
            'content' => $data['content'],
            'progress' => $data['progress'],
        ]);

        $task->update(['progress' => $data['progress'], 'status' => 'in_progress']);

        return back()->with('success', 'Progress update saved.');
    }

    /** Employee submits a finished task. */
    public function submit(Request $request, Task $task)
    {
        $this->ensureOwnOpenTask($task);

        $data = $request->validate([
            'submission_note' => 'required|string|max:5000',
            'submission_link' => 'nullable|url|max:500',
        ]);

        $task->update($data + [
            'status' => 'submitted',
            'progress' => 100,
            'submitted_at' => now(),
        ]);

        WorkUpdate::create([
            'company_id' => $task->company_id,
            'user_id' => Auth::id(),
            'task_id' => $task->id,
            'date' => Carbon::today()->toDateString(),
            'content' => 'Submitted: '.$data['submission_note'],
            'progress' => 100,
        ]);

        return back()->with('success', 'Task submitted for review.');
    }

    /** Employee posts a general daily work update (not tied to a task). */
    public function storeDailyUpdate(Request $request)
    {
        $data = $request->validate([
            'content' => 'required|string|max:3000',
        ]);

        WorkUpdate::create([
            'company_id' => $this->getActiveCompanyId(),
            'user_id' => Auth::id(),
            'task_id' => null,
            'date' => Carbon::today()->toDateString(),
            'content' => $data['content'],
        ]);

        return back()->with('success', 'Daily update saved.');
    }

    // =========================================================
    // ADMIN SIDE
    // =========================================================

    public function adminIndex(Request $request)
    {
        $companyId = $this->getActiveCompanyId();

        $tasks = Task::with(['assignee:id,name,emp_id', 'creator:id,name'])
            ->where('company_id', $companyId)
            ->when($request->filled('employee'), fn ($q) => $q->where('assigned_to', $request->input('employee')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 WHEN 'in_progress' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        return Inertia::render('Admin/Tasks/Index', [
            'tasks' => $tasks,
            'employees' => $this->companyEmployees($companyId)->get(['id', 'name', 'emp_id']),
            'filters' => $request->only('employee', 'status'),
        ]);
    }

    public function assign(Request $request)
    {
        $companyId = $this->getActiveCompanyId();

        $data = $request->validate([
            'assigned_to' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'due_date' => 'nullable|date',
            'priority' => 'required|in:low,medium,high',
        ]);

        // Assignee must belong to this company.
        $assignee = $this->companyEmployees($companyId)->where('id', $data['assigned_to'])->firstOrFail();

        Task::create($data + [
            'company_id' => $companyId,
            'assigned_to' => $assignee->id,
            'created_by' => Auth::id(),
            'source' => 'assigned',
        ]);

        return back()->with('success', 'Task assigned to '.$assignee->name.'.');
    }

    public function review(Request $request, Task $task)
    {
        $this->ensureSameCompany($task);

        abort_unless($task->isDone(), 422, 'Only submitted tasks can be reviewed.');

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review_note' => 'nullable|string|max:2000',
        ]);

        $task->update($data + [
            'status' => 'reviewed',
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
        ]);

        return back()->with('success', 'Review saved. Score updated automatically.');
    }

    public function destroy(Task $task)
    {
        $this->ensureSameCompany($task);
        $task->delete();

        return back()->with('success', 'Task deleted.');
    }

    /** Company-wide monthly performance leaderboard. */
    public function performance(Request $request)
    {
        $companyId = $this->getActiveCompanyId();
        $month = $this->parseMonth($request->input('month'));

        $rows = $this->companyEmployees($companyId)
            ->get(['id', 'name', 'emp_id', 'designation', 'department', 'photo'])
            ->map(function (User $u) use ($month) {
                $score = $this->scores->calculate($u, $month);

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'emp_id' => $u->emp_id,
                    'designation' => $u->designation,
                    'department' => $u->department,
                    'total' => $score['total'],
                    'grade' => $score['grade'],
                    'factors' => $score['factors'],
                    'kpis' => $this->scores->taskKpis($u, $month),
                ];
            })
            ->sortByDesc(fn ($r) => $r['total'] ?? -1)
            ->values();

        return Inertia::render('Admin/Performance/Index', [
            'rows' => $rows,
            'month' => $month->format('Y-m'),
            'month_name' => $month->format('F Y'),
        ]);
    }

    // =========================================================
    // Helpers
    // =========================================================

    private function companyEmployees($companyId)
    {
        return User::where('company_id', $companyId)
            ->where('id', '!=', Auth::id())
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Company Admin']))
            ->where(fn ($q) => $q->whereNull('employment_status')->orWhereNotIn('employment_status', ['fired', 'resigned']))
            ->orderBy('name');
    }

    private function ensureOwnOpenTask(Task $task): void
    {
        abort_unless((int) $task->assigned_to === (int) Auth::id(), 403);
        abort_if($task->status === 'reviewed', 422, 'This task is already reviewed.');
    }

    private function ensureSameCompany(Task $task): void
    {
        abort_unless((int) $task->company_id === (int) $this->getActiveCompanyId(), 403);
    }

    private function parseMonth(?string $value): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m', $value)->startOfMonth() : Carbon::today()->startOfMonth();
        } catch (\Throwable $e) {
            return Carbon::today()->startOfMonth();
        }
    }
}
