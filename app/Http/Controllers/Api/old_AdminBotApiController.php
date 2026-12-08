<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\Candidate;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class AdminBotApiController extends Controller
{
    /**
     * SaaS Company Resolver:
     * - Super Admin: Can pass ?company=Name or ?company_name=Name or ?company_id=ID
     * - Company Admin (Client): Strictly locked to their own $user->company_id
     */
    private function resolveCompany(Request $request): ?Company
    {
        $user = $request->user();

        // 1. Jodi Super Admin hoy
        if ($user->hasRole('Super Admin')) {
            $companyParam = $request->input('company') ?? $request->input('company_name');
            $companyId = $request->input('company_id');

            if ($companyParam) {
                return Company::where('name', 'like', "%{$companyParam}%")->first();
            }
            if ($companyId) {
                return Company::find($companyId);
            }
            if ($user->company_id) {
                return Company::find($user->company_id);
            }
            return null;
        }

        // 2. Jodi Client (Company Admin) hoy
        return Company::find($user->company_id);
    }

    private function companyNotFoundResponse(Request $request)
    {
        $availableCompanies = Company::pluck('name', 'id');
        return response()->json([
            'status'              => false,
            'message'             => 'Company not found or not specified. Please pass ?company=CompanyName in the URL.',
            'available_companies' => $availableCompanies,
        ], 404);
    }

    // ==========================================
    // 0A. GET /api/admin/companies
    // ==========================================
    public function companies(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Super Admin')) {
            $query = Company::query();
            if ($request->filled('search') || $request->filled('company')) {
                $s = $request->input('search') ?? $request->input('company');
                $query->where('name', 'like', "%{$s}%");
            }
            $companies = $query->latest()->get()->map(function ($comp) {
                return [
                    'id'              => $comp->id,
                    'name'            => $comp->name,
                    'total_employees' => User::where('company_id', $comp->id)->count(),
                    'created_at'      => $comp->created_at,
                ];
            });

            return response()->json([
                'status'    => true,
                'companies' => $companies,
            ]);
        }

        $company = Company::find($user->company_id);
        return response()->json([
            'status'    => true,
            'companies' => $company ? [$company] : [],
        ]);
    }

    // ==========================================
    // 0B. GET /api/admin/company-overview?company=CompanyName
    // ==========================================
    public function companyOverview(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) {
            return $this->companyNotFoundResponse($request);
        }

        $today = Carbon::today()->toDateString();
        $employees = User::where('company_id', $company->id)->with('roles')->get();
        $todayAttendances = Attendance::where('company_id', $company->id)->where('date', $today)->get();
        $pendingLeaves = Leave::with('user')->where('company_id', $company->id)->where('status', 'pending')->get();
        $pendingCandidates = Candidate::where('company_id', $company->id)->where('status', '!=', 'Approved')->latest()->get();

        return response()->json([
            'status'  => true,
            'company' => [
                'id'   => $company->id,
                'name' => $company->name,
            ],
            'summary' => [
                'total_employees'      => $employees->count(),
                'today_present'        => $todayAttendances->where('status', 'present')->count(),
                'today_late'           => $todayAttendances->where('status', 'late')->count(),
                'pending_leaves_count' => $pendingLeaves->count(),
                'pending_applications' => $pendingCandidates->count(),
            ],
            'employees'          => $employees,
            'pending_leaves'     => $pendingLeaves,
            'pending_candidates' => $pendingCandidates,
        ]);
    }

    // ==========================================
    // 1. GET /api/admin/attendance/today?company=CompanyName
    // ==========================================
    public function todayAttendance(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) {
            return $this->companyNotFoundResponse($request);
        }

        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $employees = User::where('company_id', $company->id)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            })
            ->get();

        $attendances = Attendance::where('company_id', $company->id)
            ->where('date', $selectedDate)
            ->get()
            ->keyBy('user_id');

        $approvedLeaves = Leave::where('company_id', $company->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $selectedDate)
            ->whereDate('end_date', '>=', $selectedDate)
            ->get()
            ->keyBy('user_id');

        $summary = ['total' => $employees->count(), 'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0];

        $list = $employees->map(function ($emp) use ($attendances, $approvedLeaves, &$summary) {
            $att = $attendances->get($emp->id);
            $leave = $approvedLeaves->get($emp->id);

            if ($att) {
                if ($att->status === 'present') $summary['present']++;
                elseif ($att->status === 'late') $summary['late']++;
                $status = $att->status;
            } elseif ($leave) {
                $summary['leave']++;
                $status = 'leave';
            } else {
                $summary['absent']++;
                $status = 'absent';
            }

            return [
                'id'               => $emp->id,
                'emp_id'           => $emp->emp_id,
                'attendance_id'    => $att->id ?? null,
                'name'             => $emp->name,
                'email'            => $emp->email,
                'phone'            => $emp->phone,
                'status'           => $status,
                'check_in'         => $att->check_in ?? null,
                'check_out'        => $att->check_out ?? null,
                'late_reason'      => $att->late_reason ?? null,
                'is_late_approved' => $att->is_late_approved ?? false,
            ];
        });

        return response()->json([
            'status'         => true,
            'company'        => $company->name,
            'date'           => $selectedDate,
            'summary'        => $summary,
            'attendanceList' => $list->values(),
        ]);
    }

    // ==========================================
    // 2. POST /api/admin/attendance/sync
    // ==========================================
    public function syncTipsoi()
    {
        Artisan::call('tipsoi:sync-attendance');
        return response()->json([
            'status'  => true,
            'message' => trim(Artisan::output()) ?: 'Tipsoi attendance synced successfully!',
        ]);
    }

    // ==========================================
    // 3. POST /api/admin/attendance/{id}/approve-late
    // ==========================================
    public function approveLate(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        if (!$request->user()->hasRole('Super Admin') && $attendance->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $attendance->update(['is_late_approved' => true]);

        return response()->json([
            'status'  => true,
            'message' => 'Late arrival approved successfully!',
            'data'    => $attendance,
        ]);
    }

    // ==========================================
    // 4. GET /api/admin/employees?company=CompanyName
    // ==========================================
    public function employees(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) {
            return $this->companyNotFoundResponse($request);
        }

        $query = User::where('company_id', $company->id);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('emp_id', 'like', "%{$s}%");
            });
        }

        return response()->json([
            'status'    => true,
            'company'   => $company->name,
            'employees' => $query->with('roles')->latest()->get(),
        ]);
    }

    // ==========================================
    // 5. GET /api/admin/employees/{id}?month_year=2026-10
    // ==========================================
    public function employeeDetails(Request $request, $id)
    {
        $employee = User::with('roles')->findOrFail($id);

        if (!$request->user()->hasRole('Super Admin') && $employee->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $filterDate = $request->input('month_year', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($filterDate);
        $month = $parsedDate->month;
        $year = $parsedDate->year;

        $attendances = Attendance::where('user_id', $employee->id)
            ->whereMonth('date', $month)->whereYear('date', $year)->get()->keyBy('date');

        $approvedLeaves = Leave::where('user_id', $employee->id)->where('status', 'approved')
            ->where(function ($q) use ($month, $year) {
                $q->whereMonth('start_date', $month)->orWhereMonth('end_date', $month);
            })->get();

        $leaveDates = [];
        foreach ($approvedLeaves as $leave) {
            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $d) {
                if ($d->month == $month && $d->year == $year) {
                    $leaveDates[$d->toDateString()] = $leave->leave_type;
                }
            }
        }

        $startOfMonth = $parsedDate->copy()->startOfMonth();
        $endOfMonth = $parsedDate->copy()->endOfMonth();
        $today = Carbon::today();
        $endDateToCalc = $parsedDate->isCurrentMonth() ? ($today->lt($endOfMonth) ? $today : $endOfMonth) : $endOfMonth;

        $completeAttendanceList = [];
        $presentCount = 0; $lateCount = 0; $absentCount = 0; $leaveCount = 0;

        for ($date = $startOfMonth->copy(); $date->lte($endDateToCalc); $date->addDay()) {
            $dateString = $date->toDateString();
            if (isset($attendances[$dateString])) {
                $att = $attendances[$dateString];
                if ($att->status === 'present') $presentCount++;
                elseif ($att->status === 'late') $lateCount++;
                $completeAttendanceList[] = [
                    'id' => $att->id, 'date' => $dateString, 'check_in' => $att->check_in,
                    'check_out' => $att->check_out, 'status' => $att->status,
                    'late_reason' => $att->late_reason, 'is_late_approved' => $att->is_late_approved,
                ];
            } elseif (isset($leaveDates[$dateString])) {
                $leaveCount++;
                $completeAttendanceList[] = ['id' => null, 'date' => $dateString, 'status' => 'leave', 'is_late_approved' => false];
            } else {
                $absentCount++;
                $completeAttendanceList[] = ['id' => null, 'date' => $dateString, 'status' => 'absent', 'is_late_approved' => false];
            }
        }

        $savedPayroll = Payroll::where('user_id', $employee->id)->where('month_year', $filterDate)->first();
        $basicSalary = (float) ($employee->basic_salary ?? 0);
        $dayCount = 30;
        $perDaySalary = $basicSalary > 0 ? ($basicSalary / $dayCount) : 0;

        $unapprovedLateCount = collect($completeAttendanceList)->filter(fn($a) => $a['status'] === 'late' && !$a['is_late_approved'])->count();
        $allowedLeave = 4;
        $countedLeaves = min($leaveCount, $allowedLeave);
        $extraUnapprovedLeaves = max(0, $leaveCount - $allowedLeave);
        $activeDays = $presentCount + $lateCount + $countedLeaves;

        $unusedLeaveDays = max(0, $allowedLeave - $leaveCount);
        $overtimeAmount = ($activeDays >= 15) ? floor($unusedLeaveDays * $perDaySalary) : 0;
        $autoAttendanceBonus = ($activeDays >= 26) ? 2000 : round((2000 / $dayCount) * $activeDays);
        $latePenaltyDays = $unapprovedLateCount > 3 ? ceil(($unapprovedLateCount - 3) / 3) : 0;
        $autoAbsentAndLateFine = round(($latePenaltyDays + $extraUnapprovedLeaves) * $perDaySalary);
        $receivedBasic = floor($activeDays * $perDaySalary);
        $netSalary = ($receivedBasic + $autoAttendanceBonus + $overtimeAmount) - $autoAbsentAndLateFine;

        return response()->json([
            'status'     => true,
            'employee'   => $employee,
            'attSummary' => [
                'month_name' => $parsedDate->format('F Y'),
                'present'    => $presentCount,
                'late'       => $lateCount,
                'absent'     => $absentCount,
                'leave'      => $leaveCount,
            ],
            'payroll'    => $savedPayroll ?: [
                'is_saved'              => false,
                'month_year'            => $filterDate,
                'basic_salary'          => round($basicSalary),
                'active_days'           => $activeDays,
                'late_days'             => $unapprovedLateCount,
                'leave_days'            => $leaveCount,
                'absent_days'           => $absentCount,
                'received_basic_salary' => $receivedBasic,
                'attendance_bonus'      => $autoAttendanceBonus,
                'overtime'              => $overtimeAmount,
                'absent_fine'           => $autoAbsentAndLateFine,
                'normal_fine'           => 0,
                'upsale_payment'        => 0,
                'advance_salary'        => 0,
                'net_salary'            => max(0, round($netSalary)),
            ],
        ]);
    }

    // ==========================================
    // 6. POST /api/admin/employees/{id}/save-payroll
    // ==========================================
    public function savePayroll(Request $request, $id)
    {
        $employee = User::findOrFail($id);

        if (!$request->user()->hasRole('Super Admin') && $employee->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $validated = $request->validate([
            'month_year'            => 'required|string',
            'day_count'             => 'nullable|numeric',
            'active_days'           => 'nullable|numeric',
            'late_days'             => 'nullable|numeric',
            'leave_days'             => 'nullable|numeric',
            'leave_days_hold'       => 'nullable|numeric',
            'absent_days'           => 'nullable|numeric',
            'training_days'         => 'nullable|numeric',
            'internship_days'       => 'nullable|numeric',
            'internship_percent'    => 'nullable|numeric',
            'received_basic_salary' => 'nullable|numeric',
            'attendance_bonus'      => 'nullable|numeric',
            'overtime'              => 'nullable|numeric',
            'eid_bonus'             => 'nullable|numeric',
            'baby_care_bonus'       => 'nullable|numeric',
            'upsale_payment'        => 'nullable|numeric',
            'training_payment'      => 'nullable|numeric',
            'internship_payment'    => 'nullable|numeric',
            'pre_payment'           => 'nullable|numeric',
            'absent_fine'           => 'nullable|numeric',
            'normal_fine'           => 'nullable|numeric',
            'advance_salary'        => 'nullable|numeric',
            'upsale_logs'           => 'nullable|array',
            'fine_logs'             => 'nullable|array',
            'advance_logs'          => 'nullable|array',
            'payment_address'       => 'nullable|string',
            'net_salary'            => 'nullable|numeric',
        ]);

        $payroll = Payroll::updateOrCreate(
            ['user_id' => $employee->id, 'month_year' => $validated['month_year']],
            array_merge($validated, [
                'company_id'   => $employee->company_id,
                'basic_salary' => (float) ($employee->basic_salary ?? 0),
            ])
        );

        return response()->json([
            'status'  => true,
            'message' => 'Payslip saved & updated successfully!',
            'payroll' => $payroll,
        ]);
    }

    // ==========================================
    // 7. GET /api/admin/leaves?company=CompanyName
    // ==========================================
    public function leaves(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) {
            return $this->companyNotFoundResponse($request);
        }

        $query = Leave::with('user')->where('company_id', $company->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json([
            'status'  => true,
            'company' => $company->name,
            'leaves'  => $query->latest()->get(),
        ]);
    }

    // ==========================================
    // 8. PATCH /api/admin/leaves/{id}/status
    // ==========================================
    public function updateLeaveStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:approved,rejected']);
        $leave = Leave::findOrFail($id);

        if (!$request->user()->hasRole('Super Admin') && $leave->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $leave->update(['status' => $request->status]);

        return response()->json([
            'status'  => true,
            'message' => "Leave request {$request->status} successfully!",
            'leave'   => $leave,
        ]);
    }

    // ==========================================
    // 9. GET /api/admin/applications?company=CompanyName
    // ==========================================
    public function candidates(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) {
            return $this->companyNotFoundResponse($request);
        }

        $candidates = Candidate::with('assessment')->where('company_id', $company->id)->latest()->get();

        return response()->json([
            'status'     => true,
            'company'    => $company->name,
            'candidates' => $candidates,
        ]);
    }

    // ==========================================
    // 10. POST /api/admin/applications/{candidate}/status
    // ==========================================
    public function updateCandidateStatus(Request $request, Candidate $candidate)
    {
        if (!$request->user()->hasRole('Super Admin') && $candidate->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $request->validate(['status' => 'required|string']);
        $candidate->update(['status' => $request->status]);

        return response()->json([
            'status'    => true,
            'message'   => 'Candidate status updated!',
            'candidate' => $candidate,
        ]);
    }

    // ==========================================
    // 11. POST /api/admin/applications/{candidate}/approve
    // ==========================================
    public function approveCandidate(Request $request, Candidate $candidate)
    {
        if (!$request->user()->hasRole('Super Admin') && $candidate->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized company access.'], 403);
        }

        $candidate->update(['status' => 'Approved']);

        do {
            $randomNumber = rand(100000, 999999);
            $randomEmpId = 'EMP-' . $randomNumber;
            $randomTipsoiId = (string) $randomNumber;
        } while (User::where('emp_id', $randomEmpId)->orWhere('tipsoi_identifier', $randomTipsoiId)->exists());

        $employee = User::firstOrCreate(
            ['email' => $candidate->email],
            [
                'name'              => $candidate->name,
                'company_id'        => $candidate->company_id,
                'phone'             => $candidate->phone,
                'emp_id'            => $randomEmpId,
                'tipsoi_identifier' => $randomTipsoiId,
                'designation'       => $candidate->position ?? 'Employee',
                'shift_type'        => 'morning',
                'resume_path'       => $candidate->resume_path,
                'nid_path'          => $candidate->nid_path,
                'certificate_path'  => $candidate->certificate_path,
                'password'          => Hash::make('password123'),
                'is_active'         => true,
            ]
        );

        $employee->assignRole('Employee');

        return response()->json([
            'status'   => true,
            'message'  => "Candidate approved as Employee (Tipsoi ID: {$employee->tipsoi_identifier})!",
            'employee' => $employee,
        ]);
    }
}
