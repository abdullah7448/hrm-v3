<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    // ১. Check In Method (Employee)
    public function checkIn(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user(); 
        
        $today = \Carbon\Carbon::today()->toDateString();
        $currentTime = \Carbon\Carbon::now();

        // ডাবল চেক-ইন রোধ করা
        $existingAttendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if ($existingAttendance) {
            return back()->with('error', 'You have already checked in today.');
        }

        $shiftStartTime = $user->shift_type === 'evening' 
            ? \Carbon\Carbon::today()->setHour(14)->setMinute(0) 
            : \Carbon\Carbon::today()->setHour(9)->setMinute(0);

        // ১০ মিনিট গ্রেস পিরিয়ড
        $graceTime = (clone $shiftStartTime)->addMinutes(10);

        $status = 'present';
        $lateReason = $request->input('late_reason');

        if ($currentTime->greaterThan($graceTime)) {
            $status = 'late';
        }

        Attendance::create([
            'company_id' => $this->getActiveCompanyId(), // 🟢 ডাইনামিক কোম্পানি আইডি
            'user_id' => $user->id,
            'date' => $today,
            'check_in' => $currentTime->toTimeString(),
            'status' => $status,
            'ip_address' => $request->ip(),
            'late_reason' => $lateReason,
            'is_late_approved' => false,
        ]);

        return back()->with('success', 'Checked In Successfully!');
    }

    // ২. Check Out Method (Employee)
    public function checkOut(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user(); 
        
        $today = \Carbon\Carbon::today()->toDateString();
        $currentTime = \Carbon\Carbon::now();

        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->whereNull('check_out')
            ->first();

        if (!$attendance) {
            return back()->with('error', 'No active check-in found for today.');
        }

        $checkInTime = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->check_in);
        $workingMinutes = $checkInTime->diffInMinutes($currentTime);

        $attendance->update([
            'check_out' => $currentTime->toTimeString(),
            'working_minutes' => $workingMinutes,
        ]);

        return back()->with('success', 'Checked Out Successfully!');
    }

    // ৩. My Attendance Page (Employee) - Complete Function with Late Reason & Approval Support
    public function myAttendance(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user(); 
        
        $filterDate = $request->input('month_year', Carbon::now()->format('Y-m'));
        
        $parsedDate = Carbon::parse($filterDate);
        $month = $parsedDate->month;
        $year = $parsedDate->year;

        // ১. ওই মাসের আসল অ্যাটেন্ডেন্সগুলো আনা
        $attendances = Attendance::where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date', 'desc')
            ->get()
            ->keyBy('date'); 

        // ২. ওই ইউজারের এই মাসের সমস্ত 'approved' লিভগুলো আনা
        $approvedLeaves = \App\Models\Leave::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where(function($query) use ($month, $year) {
                $query->whereMonth('start_date', $month)
                      ->orWhereMonth('end_date', $month);
            })
            ->get();

        // ছুটির দিনগুলোর একটা ডেট অ্যারে তৈরি করা
        $leaveDates = [];
        foreach ($approvedLeaves as $leave) {
            $period = \Carbon\CarbonPeriod::create($leave->start_date, $leave->end_date);
            foreach ($period as $date) {
                if ($date->month == $month && $date->year == $year) {
                    $leaveDates[$date->toDateString()] = $leave->leave_type;
                }
            }
        }

        // ৩. বর্তমান মাস বা নির্বাচিত মাসের পাস্ট ডেটগুলোর জন্য লজিক তৈরি
        $startOfMonth = $parsedDate->copy()->startOfMonth();
        $endOfMonth = $parsedDate->copy()->endOfMonth();
        $today = Carbon::today();
        
        $endDateToCalc = ($parsedDate->isCurrentMonth()) ? ($today->lt($endOfMonth) ? $today : $endOfMonth) : $endOfMonth;

        $completeAttendanceList = [];
        $summary = [
            'month_name' => $parsedDate->format('F Y'),
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'leave' => 0,
            'total_days' => 0,
            'total_working_minutes' => 0,
            'attendance_rate' => 0,
        ];

        for ($date = $startOfMonth->copy(); $date->lte($endDateToCalc); $date->addDay()) {
            $dateString = $date->toDateString();
            $summary['total_days']++;

            if (isset($attendances[$dateString])) {
                // পাঞ্চ রেকর্ড থাকলে (Present বা Late)
                $att = $attendances[$dateString];
                if ($att->status === 'present') $summary['present']++;
                elseif ($att->status === 'late') $summary['late']++;

                $workingMinutes = $att->working_minutes;
                if ($workingMinutes === null && $att->check_in && $att->check_out) {
                    $workingMinutes = Carbon::parse($dateString . ' ' . $att->check_in)
                        ->diffInMinutes(Carbon::parse($dateString . ' ' . $att->check_out));
                }
                if ($workingMinutes) {
                    $summary['total_working_minutes'] += (int) $workingMinutes;
                }

                $completeAttendanceList[] = [
                    'id' => $att->id,
                    'date' => $dateString,
                    'check_in' => $att->check_in,
                    'check_out' => $att->check_out,
                    'working_minutes' => $workingMinutes ? (int) $workingMinutes : null,
                    'status' => $att->status,
                    'leave_type' => null,
                    'late_reason' => $att->late_reason,             // 🟢 লেটের কারণ পাস করা হলো
                    'is_late_approved' => $att->is_late_approved,   // 🟢 অ্যাডমিনের অ্যাপ্রুভাল স্ট্যাটাস পাস করা হলো
                ];
            } elseif (isset($leaveDates[$dateString])) {
                // পাঞ্চ নাই, কিন্তু ঐ দিনে ছুটি (Leave) অনুমোদন করা আছে
                $summary['leave']++;
                $completeAttendanceList[] = [
                    'id' => null,
                    'date' => $dateString,
                    'check_in' => null,
                    'check_out' => null,
                    'working_minutes' => null,
                    'status' => 'leave',
                    'leave_type' => $leaveDates[$dateString],
                    'late_reason' => null,
                    'is_late_approved' => false,
                ];
            } else {
                // পাঞ্চও নাই, লিভও নাই -> Absent
                $summary['absent']++;
                $completeAttendanceList[] = [
                    'id' => null,
                    'date' => $dateString,
                    'check_in' => null,
                    'check_out' => null,
                    'working_minutes' => null,
                    'status' => 'absent',
                    'leave_type' => null,
                    'late_reason' => null,
                    'is_late_approved' => false,
                ];
            }
        }

        $summary['attendance_rate'] = $summary['total_days'] > 0
            ? (int) round((($summary['present'] + $summary['late']) / $summary['total_days']) * 100)
            : 0;

        // ডিসেন্ডিং অর্ডারে সাজানো (নতুন তারিখ উপরে)
        $completeAttendanceList = collect($completeAttendanceList)->sortByDesc('date')->values();

        return inertia('Employee/MyAttendance', [
            'attendances' => $completeAttendanceList,
            'summary' => $summary,
            'filterDate' => $filterDate,
        ]);
    }

    // ৪. Today's Attendance Dashboard (Admin)
    public function companyTodayAttendance(Request $request)
    {
        $admin = Auth::user(); 
        $companyId = $this->getActiveCompanyId(); 
        
        // Request থেকে date নিবে, না থাকলে আজকের তারিখ ধরবে
        $selectedDate = $request->input('date', \Carbon\Carbon::today()->toDateString());

        $employees = \App\Models\User::where('company_id', $companyId)
                   ->where('id', '!=', $admin->id) 
                   ->get();

        // নির্বাচিত তারিখের ওপর ভিত্তি করে অ্যাটেন্ডেন্স কুয়েরি
        $attendances = \App\Models\Attendance::where('company_id', $companyId)
                   ->where('date', $selectedDate)
                   ->get()
                   ->keyBy('user_id');

        // ওই নির্দিষ্ট তারিখে যাদের 'approved' লিভ আছে তাদের কালেকশন আনা
        $approvedLeaves = \App\Models\Leave::where('company_id', $companyId)
                   ->where('status', 'approved')
                   ->whereDate('start_date', '<=', $selectedDate)
                   ->whereDate('end_date', '>=', $selectedDate)
                   ->get()
                   ->keyBy('user_id');

        $summary = [
            'total' => $employees->count(),
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'leave' => 0,
        ];

        $attendanceList = $employees->map(function($emp) use ($attendances, $approvedLeaves, &$summary) {
            $att = $attendances->get($emp->id);
            $leave = $approvedLeaves->get($emp->id);
            
            if ($att) {
                if ($att->status === 'present') $summary['present']++;
                elseif ($att->status === 'late') $summary['late']++;
                
                return [
                    'id' => $emp->id,
                    'attendance_id' => $att->id,
                    'name' => $emp->name,
                    'email' => $emp->email,
                    'photo' => $emp->photo, // 🟢 Photo যুক্ত করা হলো
                    'status' => $att->status,
                    'check_in' => $att->check_in,
                    'check_out' => $att->check_out,
                    'ip_address' => $att->ip_address,
                    'late_reason' => $att->late_reason,
                    'is_late_approved' => $att->is_late_approved,
                ];
            } elseif ($leave) {
                // পাঞ্চ নাই, কিন্তু ওই দিনে ছুটি (Leave) অনুমোদন করা আছে
                $summary['leave']++;
                return [
                    'id' => $emp->id,
                    'attendance_id' => null,
                    'name' => $emp->name,
                    'email' => $emp->email,
                    'photo' => $emp->photo, // 🟢 Photo যুক্ত করা হলো
                    'status' => 'leave',
                    'check_in' => null,
                    'check_out' => null,
                    'ip_address' => null,
                    'late_reason' => null,
                    'is_late_approved' => false,
                ];
            } else {
                // পাঞ্চও নাই, লিভও নাই -> Absent
                $summary['absent']++;
                return [
                    'id' => $emp->id,
                    'attendance_id' => null,
                    'name' => $emp->name,
                    'email' => $emp->email,
                    'photo' => $emp->photo, // 🟢 Photo যুক্ত করা হলো
                    'status' => 'absent',
                    'check_in' => null,
                    'check_out' => null,
                    'ip_address' => null,
                    'late_reason' => null,
                    'is_late_approved' => false,
                ];
            }
        });

        return inertia('Admin/Attendance/Today', [
            'attendanceList' => $attendanceList,
            'summary' => $summary,
            'todayDate' => \Carbon\Carbon::parse($selectedDate)->format('F j, Y'),
            'selectedDate' => $selectedDate,
        ]);
    }

    // ৫. Employee: Late Reason Update
    public function updateLateReason(Request $request, $id)
    {
        $request->validate([
            'late_reason' => 'required|string|max:500',
        ]);

        $attendance = Attendance::where('user_id', Auth::id())->findOrFail($id);

        $attendance->update([
            'late_reason' => $request->late_reason,
        ]);

        return back()->with('success', 'Late reason submitted successfully!');
    }

    // ৬. Admin: Approve Late Entry
    public function approveLate($id)
    {
        $companyId = $this->getActiveCompanyId(); // 🟢 ডাইনামিক কোম্পানি আইডি
        
        $attendance = Attendance::findOrFail($id);
        
        // 🟢 কোম্পানি ম্যাচ করে কিনা সিকিউরিটি চেক
        if ($attendance->company_id !== $companyId) {
            abort(403);
        }

        $attendance->update([
            'is_late_approved' => true
        ]);

        return back()->with('success', 'Late arrival approved successfully! Fine waived.');
    }

    // 🟢 ৭. Admin: Manual Button Trigger for `php artisan tipsoi:sync-attendance`
    public function syncTipsoiAttendance(Request $request)
    {
        try {
            // Jodi kono specific date pass kora hoy, othoba incremental sync_time diye run hobe
            $params = [];
            if ($request->filled('date')) {
                $params['--date'] =$request->input('date');
            }

            \Illuminate\Support\Facades\Artisan::call('tipsoi:sync-attendance', $params);$output = trim(\Illuminate\Support\Facades\Artisan::output());

            return back()->with('success', $output ?: 'Tipsoi machine attendance synced successfully!');
        } catch (\Exception $e) {             \Illuminate\Support\Facades\Log::error('Manual Tipsoi Sync Failed: ' .$e->getMessage());
            return back()->with('error', 'Failed to sync Tipsoi attendance: ' . $e->getMessage());
        }
    }
}