<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Shift;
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
        $user->load('shift');
        $employeeShift = $user->resolveShiftSchedule();
        
        $today = \Carbon\Carbon::today()->toDateString();
        $currentTime = \Carbon\Carbon::now();

        // ডাবল চেক-ইন রোধ করা
        $existingAttendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if ($existingAttendance) {
            return back()->with('error', 'You have already checked in today.');
        }

        $lateReason = $request->input('late_reason');
        $status = Shift::determineCheckInStatus($user, $currentTime, $today);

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

        app(\App\Services\TelegramAttendanceService::class)->sendPunchNotification($user, 'check_in', $currentTime, [
            'status' => $status,
            'verify_mode' => 'web',
        ]);

        return back()->with('success', 'Checked In Successfully!');
    }

    // ২. Check Out Method (Employee)
    public function checkOut(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load('shift');
        $employeeShift = $user->resolveShiftSchedule();
        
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
        $workingMinutes = (int) round($checkInTime->diffInMinutes($currentTime));

        $attendance->update([
            'check_out' => $currentTime->toTimeString(),
            'working_minutes' => $workingMinutes,
        ]);

        app(\App\Services\TelegramAttendanceService::class)->sendPunchNotification($user, 'check_out', $currentTime, [
            'working_minutes' => $workingMinutes,
            'verify_mode' => 'web',
        ]);

        return back()->with('success', 'Checked Out Successfully!');
    }

    // ৩. My Attendance Page (Employee) - Complete Function with Late Reason & Approval Support
    public function myAttendance(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load('shift');
        $employeeShift = $user->resolveShiftSchedule();
        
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

                $shiftEval = Shift::evaluateAttendance($employeeShift, $dateString, $att->check_in, $att->check_out);

                $completeAttendanceList[] = array_merge($shiftEval, [
                    'id' => $att->id,
                    'date' => $dateString,
                    'check_in' => $att->check_in,
                    'check_out' => $att->check_out,
                    'working_minutes' => $workingMinutes ? (int) $workingMinutes : null,
                    'status' => $att->status,
                    'leave_type' => null,
                    'late_reason' => $att->late_reason,             // 🟢 লেটের কারণ পাস করা হলো
                    'is_late_approved' => $att->is_late_approved,   // 🟢 অ্যাডমিনের অ্যাপ্রুভাল স্ট্যাটাস পাস করা হলো
                ]);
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
            'employeeShift' => $employeeShift,
        ]);
    }

    // ৪. Company Attendance Dashboard (Admin - Today / Last 7 Days / All / Date-wise Filter)
    public function companyTodayAttendance(Request $request)
    {
        $admin = Auth::user();
        $companyId = $this->getActiveCompanyId();
        $today = Carbon::today();
        $todayStr = $today->toDateString();

        $activeTab = $request->input('tab');
        $selectedDate = $request->input('date');

        if (! in_array($activeTab, ['today', 'last_7_days', 'all', 'custom'], true)) {
            $activeTab = filled($selectedDate) ? 'custom' : 'today';
        }

        if ($activeTab === 'today') {
            $selectedDate = $todayStr;
        } elseif ($activeTab === 'custom' && blank($selectedDate)) {
            $selectedDate = $todayStr;
            $activeTab = 'today';
        }

        $employees = User::with('shift')
            ->where('company_id', $companyId)
            ->where('id', '!=', $admin->id)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            })
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => 0,
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'leave' => 0,
        ];

        $attendanceList = collect();

        if ($activeTab === 'all') {
            // All historical recorded attendance entries for this company
            $records = Attendance::with('user.shift')
                ->where('company_id', $companyId)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($records as $att) {
                if (! $att->user) {
                    continue;
                }
                $status = $att->status ?: 'present';
                $summary['total']++;
                if ($status === 'present') {
                    $summary['present']++;
                } elseif ($status === 'late') {
                    $summary['late']++;
                } elseif ($status === 'leave') {
                    $summary['leave']++;
                } else {
                    $summary['absent']++;
                }

                $shiftEval = Shift::evaluateAttendance(
                    $att->user->resolveShiftSchedule(),
                    (string) $att->date,
                    $att->check_in,
                    $att->check_out
                );

                $attendanceList->push(array_merge($shiftEval, [
                    'row_key' => "att-{$att->id}",
                    'id' => $att->user->id,
                    'attendance_id' => $att->id,
                    'date' => $att->date,
                    'name' => $att->user->name,
                    'email' => $att->user->email,
                    'emp_id' => $att->user->emp_id,
                    'photo' => $att->user->photo,
                    'status' => $status,
                    'check_in' => $att->check_in,
                    'check_out' => $att->check_out,
                    'ip_address' => $att->ip_address,
                    'late_reason' => $att->late_reason,
                    'is_late_approved' => (bool) $att->is_late_approved,
                ]));
            }

            $periodLabel = 'All Recorded Attendance History';
        } else {
            // Single day ('today' or 'custom') OR 7-day range ('last_7_days')
            if ($activeTab === 'last_7_days') {
                $rangeStart = $today->copy()->subDays(6);
                $rangeEnd = $today->copy();
                $periodLabel = $rangeStart->format('M j, Y') . ' – ' . $rangeEnd->format('M j, Y') . ' (Last 7 Days)';
            } else {
                $targetDay = Carbon::parse($selectedDate ?: $todayStr);
                $rangeStart = $targetDay->copy();
                $rangeEnd = $targetDay->copy();
                $periodLabel = $targetDay->format('F j, Y') . ($targetDay->isToday() ? ' (Today)' : '');
            }

            $attendancesByDateUser = Attendance::where('company_id', $companyId)
                ->whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                ->get()
                ->groupBy('date')
                ->map(fn ($dayRows) => $dayRows->keyBy('user_id'));

            $approvedLeaves = \App\Models\Leave::where('company_id', $companyId)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $rangeEnd->toDateString())
                ->whereDate('end_date', '>=', $rangeStart->toDateString())
                ->get();

            $leaveMap = [];
            foreach ($approvedLeaves as $leave) {
                $period = \Carbon\CarbonPeriod::create($leave->start_date, $leave->end_date);
                foreach ($period as $d) {
                    $ds = $d->toDateString();
                    if ($ds >= $rangeStart->toDateString() && $ds <= $rangeEnd->toDateString()) {
                        $leaveMap[$ds][$leave->user_id] = $leave;
                    }
                }
            }

            // Iterate newest date first
            $dates = [];
            for ($d = $rangeEnd->copy(); $d->gte($rangeStart); $d->subDay()) {
                $dates[] = $d->toDateString();
            }

            foreach ($dates as $dateStr) {
                $dayAttendances = $attendancesByDateUser->get($dateStr, collect());

                foreach ($employees as $emp) {
                    $att = $dayAttendances->get($emp->id);
                    $leave = $leaveMap[$dateStr][$emp->id] ?? null;
                    $empSchedule = $emp->resolveShiftSchedule();

                    $summary['total']++;

                    if ($att) {
                        if ($att->status === 'present') {
                            $summary['present']++;
                        } elseif ($att->status === 'late') {
                            $summary['late']++;
                        } else {
                            $summary['absent']++;
                        }

                        $shiftEval = Shift::evaluateAttendance($empSchedule, $dateStr, $att->check_in, $att->check_out);

                        $attendanceList->push(array_merge($shiftEval, [
                            'row_key' => "{$dateStr}-{$emp->id}-{$att->id}",
                            'id' => $emp->id,
                            'attendance_id' => $att->id,
                            'date' => $dateStr,
                            'name' => $emp->name,
                            'email' => $emp->email,
                            'emp_id' => $emp->emp_id,
                            'photo' => $emp->photo,
                            'status' => $att->status,
                            'check_in' => $att->check_in,
                            'check_out' => $att->check_out,
                            'ip_address' => $att->ip_address,
                            'late_reason' => $att->late_reason,
                            'is_late_approved' => (bool) $att->is_late_approved,
                        ]));
                    } elseif ($leave) {
                        $summary['leave']++;
                        $shiftMeta = Shift::evaluateAttendance($empSchedule, $dateStr, null, null);
                        $attendanceList->push(array_merge($shiftMeta, [
                            'row_key' => "{$dateStr}-{$emp->id}-leave",
                            'id' => $emp->id,
                            'attendance_id' => null,
                            'date' => $dateStr,
                            'name' => $emp->name,
                            'email' => $emp->email,
                            'emp_id' => $emp->emp_id,
                            'photo' => $emp->photo,
                            'status' => 'leave',
                            'check_in' => null,
                            'check_out' => null,
                            'ip_address' => null,
                            'late_reason' => $leave->leave_type,
                            'is_late_approved' => false,
                        ]));
                    } else {
                        $summary['absent']++;
                        $shiftMeta = Shift::evaluateAttendance($empSchedule, $dateStr, null, null);
                        $attendanceList->push(array_merge($shiftMeta, [
                            'row_key' => "{$dateStr}-{$emp->id}-absent",
                            'id' => $emp->id,
                            'attendance_id' => null,
                            'date' => $dateStr,
                            'name' => $emp->name,
                            'email' => $emp->email,
                            'emp_id' => $emp->emp_id,
                            'photo' => $emp->photo,
                            'status' => 'absent',
                            'check_in' => null,
                            'check_out' => null,
                            'ip_address' => null,
                            'late_reason' => null,
                            'is_late_approved' => false,
                        ]));
                    }
                }
            }
        }

        return inertia('Admin/Attendance/Today', [
            'attendanceList' => $attendanceList->values(),
            'summary' => $summary,
            'todayDate' => $periodLabel,
            'selectedDate' => $selectedDate ?: $todayStr,
            'activeTab' => $activeTab,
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

    // 🟢 ৭. Admin: Manual Button Trigger for Tipsoi Cloud Sync
    public function syncTipsoiAttendance(Request $request, \App\Services\TipsoiSyncService $tipsoiSync)
    {
        $forcedDate = $request->filled('date') ? (string) $request->input('date') : null;
        $result = $tipsoiSync->sync($forcedDate, 30, false);

        if (! ($result['status'] ?? false)) {
            return back()->with('error', $result['message'] ?: 'Tipsoi Cloud API sync failed. Set TIPSOI_API_TOKEN in .env or use Direct Biometric WebSocket.');
        }

        return back()->with('success', $result['message'] ?: 'Tipsoi machine attendance synced successfully!');
    }

    // 🟢 ৮. Automatic Throttled Background Sync (Called automatically by open dashboard/attendance tabs every 20s)
    public function autoSyncTipsoi(Request $request, \App\Services\TipsoiSyncService $tipsoiSync)
    {
        $result = $tipsoiSync->syncIfDue(20);

        return response()->json([
            'status' => (bool) ($result['status'] ?? false),
            'configured' => (bool) ($result['configured'] ?? false),
            'throttled' => (bool) ($result['throttled'] ?? false),
            'skipped' => (bool) ($result['skipped'] ?? false),
            'processed' => (int) ($result['processed'] ?? 0),
            'changes' => (int) ($result['changes'] ?? 0),
            'last_synced_at' => $result['last_synced_at'] ?? null,
        ]);
    }
}