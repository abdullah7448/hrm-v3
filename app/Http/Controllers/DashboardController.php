<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Attendance;
use App\Models\User;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\WebApplication;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $activeCompanyId = $this->getActiveCompanyId();
        
        $todayAttendance = null;
        $monthlyAttendances = [];
        $monthlySummary = null;
        $adminStats = null;
        $employeeDashboard = null;

        // ==========================================
        // 1. Admin & Super Admin Dashboard Logic (Priority First)
        // ==========================================
        if ($user->hasAnyRole(['Super Admin', 'Company Admin'])) {
            $today = Carbon::today()->toDateString();
            $isSuperAdmin = $user->hasRole('Super Admin');
            
            // DYNAMIC LOGIC: Global Mode Check
            $isGlobalMode = $isSuperAdmin && empty($activeCompanyId);
            $targetCompanyId = $isGlobalMode ? null : ($activeCompanyId ?: $user->company_id);

            // 1. Total Employees
            $totalEmployees = User::whereDoesntHave('roles', function($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            })->when(!$isGlobalMode, function($q) use ($targetCompanyId) {
                $q->where('company_id', $targetCompanyId);
            })->count();

            // 2. Today Present & Late
            $todayPresent = Attendance::where('date', $today)->where('status', 'present')
                ->when(!$isGlobalMode, fn($q) => $q->where('company_id', $targetCompanyId))->count();

            $todayLate = Attendance::where('date', $today)->where('status', 'late')
                ->when(!$isGlobalMode, fn($q) => $q->where('company_id', $targetCompanyId))->count();

            // 3. Today Approved Leaves
            $todayOnLeave = Leave::where('status', 'approved')
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->when(!$isGlobalMode, fn($q) => $q->where('company_id', $targetCompanyId))->count();

            // 4. DYNAMIC ABSENT CALCULATION
            $todayAbsent = max(0, $totalEmployees - ($todayPresent + $todayLate + $todayOnLeave));

            // Pending Leave Requests
            $pendingLeaves = Leave::where('status', 'pending')
                ->when(!$isGlobalMode, fn($q) => $q->where('company_id', $targetCompanyId))->count();

            $pendingCandidates = Candidate::where('status', '!=', 'Approved')
                ->when(!$isGlobalMode, fn($q) => $q->where('company_id', $targetCompanyId))->count();

            $totalCompanies = $isGlobalMode ? Company::count() : null;
            $totalWebApplications = $isGlobalMode ? WebApplication::count() : null;
            $activeWebApplications = $isGlobalMode ? WebApplication::where('is_active', true)->count() : null;

            // API Tokens 
            $apiTokens = $user->tokens()->orderBy('created_at', 'desc')->get()->map(function($token) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => $token->abilities,
                    'created_at' => $token->created_at->format('d M Y, h:i A'),
                ];
            });

            $adminStats = [
                'is_super_admin' => $isSuperAdmin,
                'is_global_mode' => $isGlobalMode,
                'total_companies' => $totalCompanies,
                'total_web_applications' => $totalWebApplications,
                'active_web_applications' => $activeWebApplications,
                'total_employees' => $totalEmployees,
                'today_present' => $todayPresent,
                'today_late' => $todayLate,
                'today_absent' => $todayAbsent,       
                'pending_leaves' => $pendingLeaves,
                'pending_candidates' => $pendingCandidates,
                'api_tokens' => $apiTokens,
            ];
        }
        // ==========================================
        // 2. Employee Dashboard Logic
        // ==========================================
        else {
            $todayAttendance = Attendance::where('user_id', $user->id)
                ->where('date', Carbon::today()->toDateString())
                ->first();

            $currentMonth = Carbon::now()->month;
            $currentYear = Carbon::now()->year;
            $parsedDate = Carbon::now();

            $attendances = Attendance::where('user_id', $user->id)
                ->whereMonth('date', $currentMonth)
                ->whereYear('date', $currentYear)
                ->get()
                ->keyBy('date');

            $approvedLeaves = Leave::where('user_id', $user->id)
                ->where('status', 'approved')
                ->where(function($query) use ($currentMonth, $currentYear) {
                    $query->whereMonth('start_date', $currentMonth)
                          ->orWhereMonth('end_date', $currentMonth);
                })
                ->get();

            $leaveDates = [];
            foreach ($approvedLeaves as $leave) {
                $period = \Carbon\CarbonPeriod::create($leave->start_date, $leave->end_date);
                foreach ($period as $date) {
                    if ($date->month == $currentMonth && $date->year == $currentYear) {
                        $leaveDates[$date->toDateString()] = $leave->leave_type;
                    }
                }
            }

            $startOfMonth = $parsedDate->copy()->startOfMonth();
            $endOfMonth = $parsedDate->copy()->endOfMonth();
            $today = Carbon::today();
            
            $endDateToCalc = $today->lt($endOfMonth) ? $today : $endOfMonth;

            $completeAttendanceList = [];
            $presentCount = 0; $lateCount = 0; $absentCount = 0; $leaveCount = 0;

            for ($date = $startOfMonth->copy(); $date->lte($endDateToCalc); $date->addDay()) {
                $dateString = $date->toDateString();

                if (isset($attendances[$dateString])) {
                    $att = $attendances[$dateString];
                    if ($att->status === 'present') {
                        $presentCount++;
                    } elseif ($att->status === 'late') {
                        $lateCount++;
                    }

                    $completeAttendanceList[] = [
                        'id' => $att->id,
                        'date' => $dateString,
                        'check_in' => $att->check_in,
                        'check_out' => $att->check_out,
                        'status' => $att->status,
                        'late_reason' => $att->late_reason,
                        'is_late_approved' => $att->is_late_approved,
                    ];
                } elseif (isset($leaveDates[$dateString])) {
                    $leaveCount++;
                    $completeAttendanceList[] = [
                        'id' => null, 'date' => $dateString, 'check_in' => null, 'check_out' => null, 
                        'status' => 'leave', 'late_reason' => null, 'is_late_approved' => false,
                    ];
                } else {
                    $absentCount++;
                    $completeAttendanceList[] = [
                        'id' => null, 'date' => $dateString, 'check_in' => null, 'check_out' => null, 
                        'status' => 'absent', 'late_reason' => null, 'is_late_approved' => false,
                    ];
                }
            }

            $completeAttendanceList = collect($completeAttendanceList)->sortByDesc('date')->values();
            $monthlyAttendances = $completeAttendanceList;

            $totalTrackedDays = $presentCount + $lateCount + $absentCount + $leaveCount;
            $attendanceRate = $totalTrackedDays > 0
                ? (int) round((($presentCount + $lateCount) / $totalTrackedDays) * 100)
                : 0;
            $unapprovedLateCount = $completeAttendanceList
                ->filter(fn ($att) => $att['status'] === 'late' && ! $att['is_late_approved'])
                ->count();

            $monthlySummary = [
                'month_name' => $parsedDate->format('F Y'),
                'present' => $presentCount,
                'late' => $lateCount,
                'absent' => $absentCount,
                'leave' => $leaveCount,
                'total_days' => $totalTrackedDays,
                'attendance_rate' => $attendanceRate,
                'unapproved_late' => $unapprovedLateCount,
            ];

            // Real Leave Summary (Current Year + Recent Requests)
            $allUserLeaves = Leave::where('user_id', $user->id)->latest()->get();
            $approvedLeavesYear = $allUserLeaves->filter(function ($l) use ($currentYear) {
                return $l->status === 'approved' && (
                    Carbon::parse($l->start_date)->year === $currentYear
                    || Carbon::parse($l->end_date)->year === $currentYear
                );
            });

            $approvedDaysThisYear = 0;
            $leaveByType = [];
            foreach ($approvedLeavesYear as $l) {
                $days = Carbon::parse($l->start_date)->diffInDays(Carbon::parse($l->end_date)) + 1;
                $approvedDaysThisYear += $days;
                $typeKey = $l->leave_type ?: 'General Leave';
                $leaveByType[$typeKey] = ($leaveByType[$typeKey] ?? 0) + $days;
            }

            $recentLeaves = $allUserLeaves->take(5)->map(function ($l) {
                $days = Carbon::parse($l->start_date)->diffInDays(Carbon::parse($l->end_date)) + 1;
                return [
                    'id' => $l->id,
                    'leave_type' => $l->leave_type,
                    'start_date' => $l->start_date,
                    'end_date' => $l->end_date,
                    'days' => $days,
                    'reason' => $l->reason,
                    'status' => $l->status,
                ];
            })->values();

            // Real Payroll Summary (Current Month + Latest Saved Payslip)
            $currentMonthKey = $parsedDate->format('Y-m');
            $currentPayroll = Payroll::where('user_id', $user->id)
                ->where('month_year', $currentMonthKey)
                ->first();
            $latestPayroll = $currentPayroll ?: Payroll::where('user_id', $user->id)
                ->orderByDesc('month_year')
                ->first();

            $basicSalary = (float) ($user->basic_salary ?? 0);
            $dayCount = $parsedDate->daysInMonth; // Auto 28, 29, 30, or 31 based on current month
            $perDaySalary = $basicSalary > 0 ? ($basicSalary / $dayCount) : 0;
            $allowedLeave = 4;
            $countedLeaves = min($leaveCount, $allowedLeave);
            $extraUnapprovedLeaves = max(0, $leaveCount - $allowedLeave);
            $activeDays = $presentCount + $lateCount + $countedLeaves;
            $unusedLeaveDays = max(0, $allowedLeave - $leaveCount);
            $overtimeAmount = ($activeDays >= 15) ? floor(($unusedLeaveDays * $perDaySalary) + 0.0001) : 0;
            $fullBonusThreshold = max(1, $dayCount - $allowedLeave);
            $autoBonus = ($activeDays >= $fullBonusThreshold) ? 2000 : round((2000 / $dayCount) * $activeDays);
            $latePenaltyDays = $unapprovedLateCount > 3 ? ceil(($unapprovedLateCount - 3) / 3) : 0;
            $autoFine = round(($latePenaltyDays + $extraUnapprovedLeaves) * $perDaySalary);
            $receivedBasic = ($activeDays >= $dayCount)
                ? round($basicSalary)
                : floor(($activeDays * $perDaySalary) + 0.0001);
            $estimatedNet = max(0, round(($receivedBasic + $autoBonus + $overtimeAmount) - $autoFine));

            $company = $user->company_id ? Company::find($user->company_id) : null;
            $user->load('shift');
            $shiftSchedule = $user->resolveShiftSchedule();

            $employeeDashboard = [
                'profile' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'emp_id' => $user->emp_id,
                    'designation' => $user->designation ?: 'Employee',
                    'department' => $user->department ?: 'General',
                    'shift_type' => $user->shift_type ?: 'morning',
                    'shift' => $shiftSchedule,
                    'joining_date' => $user->joining_date,
                    'company_name' => $company?->name,
                    'photo_url' => $user->photo ? '/storage/' . ltrim($user->photo, '/') : null,
                    'employment_status' => $user->employment_status ?: 'active',
                ],
                'documents' => [
                    ['label' => 'Profile Photo', 'url' => $user->photo ? '/storage/' . ltrim($user->photo, '/') : null],
                    ['label' => 'Resume / CV', 'url' => $user->resume_path ? '/storage/' . ltrim($user->resume_path, '/') : null],
                    ['label' => 'National ID (NID)', 'url' => $user->nid_path ? '/storage/' . ltrim($user->nid_path, '/') : null],
                    ['label' => 'Certificate', 'url' => $user->certificate_path ? '/storage/' . ltrim($user->certificate_path, '/') : null],
                    ['label' => 'Deed Paper', 'url' => $user->deed_paper_path ? '/storage/' . ltrim($user->deed_paper_path, '/') : null],
                    ['label' => 'IQ Assessment', 'url' => $user->iq_pdf_path ? '/storage/' . ltrim($user->iq_pdf_path, '/') : null],
                ],
                'leaves' => [
                    'approved_count' => $allUserLeaves->where('status', 'approved')->count(),
                    'pending_count' => $allUserLeaves->where('status', 'pending')->count(),
                    'rejected_count' => $allUserLeaves->where('status', 'rejected')->count(),
                    'approved_days_this_year' => $approvedDaysThisYear,
                    'by_type' => $leaveByType,
                    'recent' => $recentLeaves,
                ],
                'payroll' => [
                    'basic_salary' => round($basicSalary),
                    'current_month_label' => $parsedDate->format('F Y'),
                    'is_current_saved' => (bool) $currentPayroll,
                    'current_net' => $currentPayroll ? round((float) $currentPayroll->net_salary) : $estimatedNet,
                    'current_bonus' => $currentPayroll ? round((float) $currentPayroll->attendance_bonus) : $autoBonus,
                    'current_overtime' => $currentPayroll ? round((float) $currentPayroll->overtime) : $overtimeAmount,
                    'current_fine' => $currentPayroll ? round((float) $currentPayroll->absent_fine + (float) $currentPayroll->normal_fine) : $autoFine,
                    'active_days' => $currentPayroll ? (int) $currentPayroll->active_days : $activeDays,
                    'latest_saved' => $latestPayroll ? [
                        'month_year' => $latestPayroll->month_year,
                        'net_salary' => round((float) $latestPayroll->net_salary),
                        'payment_address' => $latestPayroll->payment_address ?: 'Cash',
                        'updated_at' => $latestPayroll->updated_at?->format('d M Y'),
                    ] : null,
                ],
            ];
        }

        return Inertia::render('Admin/Dashboard', [
            'todayAttendance' => $todayAttendance,
            'monthlyAttendances' => $monthlyAttendances,
            'monthlySummary' => $monthlySummary,
            'employeeDashboard' => $employeeDashboard,
            'adminStats' => $adminStats,
            'active_company_id' => session('active_company_id'), 
            'flash_token' => session('new_api_token'), 
        ]);
    }

    public function generateApiToken(Request $request)
    {
        $request->validate([
            'token_name' => 'required|string|max:100',
            'access_type' => 'required|in:read-only,full-access'
        ]);

        $user = User::find(Auth::id());
        $abilities = $request->access_type === 'read-only' ? ['read'] : ['*'];
        $tokenResult = $user->createToken($request->token_name, $abilities);

        return back()->with('new_api_token', $tokenResult->plainTextToken);
    }

    public function revokeApiToken($id)
    {
        $user = User::find(Auth::id());
        $user->tokens()->where('id', $id)->delete();
        return back();
    }
}