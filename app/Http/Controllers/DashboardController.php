<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Attendance;
use App\Models\User;
use App\Models\Leave;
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

            $monthlySummary = [
                'month_name' => $parsedDate->format('F Y'),
                'present' => $presentCount,
                'late' => $lateCount,
                'absent' => $absentCount,
                'leave' => $leaveCount,
                'total_days' => $presentCount + $lateCount + $absentCount + $leaveCount,
            ];
        }

        return Inertia::render('Admin/Dashboard', [
            'todayAttendance' => $todayAttendance,
            'monthlyAttendances' => $monthlyAttendances,
            'monthlySummary' => $monthlySummary,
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