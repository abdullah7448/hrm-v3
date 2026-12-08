<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        // 🟢 এটি এখন সরাসরি Base Controller (Controller.php) থেকে কল হচ্ছে!
        $companyId = $this->getActiveCompanyId();
        
        // এমপ্লয়িদের জন্য ভেরিয়েবল
        $todayAttendance = null;
        $monthlyAttendances = [];
        $monthlySummary = null;

        // অ্যাডমিনদের জন্য ভেরিয়েবল
        $adminStats = null;

        // ==========================================
        // ১. যদি ইউজার Employee হয় (এমপ্লয়ি ড্যাশবোর্ড)
        // ==========================================
        if ($user->hasAnyRole(['Employee', 'employee'])) {
            
            $todayAttendance = Attendance::where('user_id', $user->id)
                ->where('date', Carbon::today()->toDateString())
                ->first();

            $currentMonth = Carbon::now()->month;
            $currentYear = Carbon::now()->year;
            $parsedDate = Carbon::now();

            // ওই মাসের আসল অ্যাটেন্ডেন্সগুলো আনা
            $attendances = Attendance::where('user_id', $user->id)
                ->whereMonth('date', $currentMonth)
                ->whereYear('date', $currentYear)
                ->get()
                ->keyBy('date');

            // ওই ইউজারের এই মাসের সমস্ত 'approved' লিভগুলো আনা
            $approvedLeaves = \App\Models\Leave::where('user_id', $user->id)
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

            // বর্তমান মাসের ১ তারিখ থেকে আজ পর্যন্ত লুপ চালিয়ে মিসিং ডেটগুলোতে Leave বা Absent বসানো
            $startOfMonth = $parsedDate->copy()->startOfMonth();
            $endOfMonth = $parsedDate->copy()->endOfMonth();
            $today = Carbon::today();
            
            $endDateToCalc = $today->lt($endOfMonth) ? $today : $endOfMonth;

            $completeAttendanceList = [];
            $presentCount = 0;
            $lateCount = 0;
            $absentCount = 0;
            $leaveCount = 0;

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
                        'id' => null,
                        'date' => $dateString,
                        'check_in' => null,
                        'check_out' => null,
                        'status' => 'leave',
                        'late_reason' => null,
                        'is_late_approved' => false,
                    ];
                } else {
                    $absentCount++;
                    $completeAttendanceList[] = [
                        'id' => null,
                        'date' => $dateString,
                        'check_in' => null,
                        'check_out' => null,
                        'status' => 'absent',
                        'late_reason' => null,
                        'is_late_approved' => false,
                    ];
                }
            }

            // নতুন তারিখ উপরে দেখানোর জন্য সর্ট করা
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
        // ==========================================
        // ২. যদি ইউজার Company Admin বা Super Admin হয়
        // ==========================================
        else {
            $today = Carbon::today()->toDateString();

            // ওই নির্দিষ্ট কোম্পানির মোট এমপ্লয়ি
            $totalEmployees = User::where('company_id', $companyId)
                                  ->role(['Employee', 'employee'])
                                  ->count();

            // আজকের প্রেজেন্ট এবং লেট (নির্দিষ্ট কোম্পানির)
            $todayPresent = Attendance::where('company_id', $companyId)
                                      ->where('date', $today)
                                      ->where('status', 'present')
                                      ->count();

            $todayLate = Attendance::where('company_id', $companyId)
                                   ->where('date', $today)
                                   ->where('status', 'late')
                                   ->count();

            $adminStats = [
                'total_employees' => $totalEmployees,
                'today_present' => $todayPresent,
                'today_late' => $todayLate,
            ];
        }

        return Inertia::render('Admin/Dashboard', [
            'todayAttendance' => $todayAttendance,
            'monthlyAttendances' => $monthlyAttendances,
            'monthlySummary' => $monthlySummary,
            'adminStats' => $adminStats,
            'active_company_id' => session('active_company_id'), 
        ]);
    }
}