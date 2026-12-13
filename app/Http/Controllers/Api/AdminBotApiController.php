<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\Candidate;
use App\Models\Department;
use App\Models\Position;
use App\Models\Question;
use App\Models\WebApplication;
use App\Services\EmployeeWebAppSyncService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminBotApiController extends Controller
{
    // ==========================================
    // 🔒 1. Core Security & Resolvers
    // ==========================================

    private function ensureFullAccess(Request $request)
    {
        if (! $request->user()->currentAccessToken()->can('*')) {
            abort(response()->json([
                'status' => false,
                'message' => 'Forbidden: This is a Read-Only API token. You cannot modify data.'
            ], 403));
        }
    }

    private function resolveCompany(Request $request): ?Company
    {
        $user = $request->user();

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

        return Company::find($user->company_id);
    }

    private function companyNotFoundResponse(Request $request)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Company not found or not specified. Please pass ?company=CompanyName in the URL.',
        ], 404);
    }

    // ==========================================
    // 🏢 2. SaaS Master Routes (Super Admin)
    // ==========================================

    public function companies(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Super Admin')) {
            $query = Company::with('webApplications:id,name,is_active');
            if ($request->filled('search')) {
                $query->where('name', 'like', "%{$request->search}%");
            }
            return response()->json(['status' => true, 'companies' => $query->latest()->get()]);
        }

        $company = Company::with('webApplications:id,name,is_active')->find($user->company_id);
        return response()->json(['status' => true, 'companies' => $company ? [$company] : []]);
    }

    public function createCompany(Request $request)
    {
        $this->ensureFullAccess($request);
        if (!$request->user()->hasRole('Super Admin')) return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:companies,email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'web_application_ids' => 'nullable|array',
            'web_application_ids.*' => 'integer|exists:web_applications,id',
        ]);

        $company = Company::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => 'active',
        ]);

        if ($request->has('web_application_ids')) {
            $company->webApplications()->sync(array_values(array_unique(array_map('intval', $request->input('web_application_ids', [])))));
        }

        // 🟢 FIXED: Create Company Admin 
        $admin = User::create([
            'company_id' => $company->id,
            'name' => $request->name . ' Admin',
            'email' => $request->email,
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);
        $admin->assignRole('Company Admin');

        if ($request->has('web_application_ids')) {
            app(EmployeeWebAppSyncService::class)->syncCompanyCreated($company, $admin, 'password123');
        }

        return response()->json(['status' => true, 'message' => 'Company and Admin created', 'company' => $company]);
    }

    public function updateCompany(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        if (!$request->user()->hasRole('Super Admin')) return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);

        $company = Company::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:companies,email,' . $company->id,
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'web_application_ids' => 'nullable|array',
            'web_application_ids.*' => 'integer|exists:web_applications,id',
        ]);

        $company->update($request->only(['name', 'email', 'phone', 'status', 'domain']));

        if ($request->has('web_application_ids')) {
            $previousIds = $company->webApplications()->pluck('web_applications.id')->map(fn ($wid) => (int) $wid)->all();
            $newIds = array_values(array_unique(array_map('intval', $request->input('web_application_ids', []))));
            $company->webApplications()->sync($newIds);

            $newlyAddedIds = array_values(array_diff($newIds, $previousIds));
            if (! empty($newlyAddedIds)) {
                $newlyAddedApps = WebApplication::whereIn('id', $newlyAddedIds)->get();
                app(EmployeeWebAppSyncService::class)->syncCompanyEmployees($company, $newlyAddedApps);
            }
        }

        app(EmployeeWebAppSyncService::class)->syncCompanyUpdated($company->fresh());

        return response()->json(['status' => true, 'message' => 'Company updated', 'company' => $company->load('webApplications:id,name,is_active')]);
    }

    public function deleteCompany(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        if (!$request->user()->hasRole('Super Admin')) return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);

        $company = Company::findOrFail($id);
        app(EmployeeWebAppSyncService::class)->syncCompanyDeleted($company);
        User::where('company_id', $company->id)->delete();
        $company->delete();

        return response()->json(['status' => true, 'message' => 'Company deleted successfully']);
    }

    public function companyOverview(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $today = Carbon::today()->toDateString();
        $employees = User::where('company_id', $company->id)->whereDoesntHave('roles', function ($q) {
            $q->whereIn('name', ['Super Admin', 'Company Admin']);
        })->get();

        $totalEmployees = $employees->count();

        $todayPresent = Attendance::where('company_id', $company->id)->where('date', $today)->where('status', 'present')->count();
        $todayLate = Attendance::where('company_id', $company->id)->where('date', $today)->where('status', 'late')->count();
        
        $todayOnLeave = Leave::where('company_id', $company->id)->where('status', 'approved')
                ->where('start_date', '<=', $today)->where('end_date', '>=', $today)->count();

        $todayAbsent = max(0, $totalEmployees - ($todayPresent + $todayLate + $todayOnLeave));

        $pendingLeaves = Leave::where('company_id', $company->id)->where('status', 'pending')->count();
        $pendingCandidates = Candidate::where('company_id', $company->id)->where('status', '!=', 'Approved')->count();
        
        return response()->json([
            'status'  => true,
            'company' => ['id' => $company->id, 'name' => $company->name],
            'summary' => [
                'total_employees'      => $totalEmployees,
                'today_present'        => $todayPresent,
                'today_late'           => $todayLate,
                'today_absent'         => $todayAbsent,
                'today_on_leave'       => $todayOnLeave,
                'pending_leaves_count' => $pendingLeaves,
                'pending_candidates'   => $pendingCandidates,
            ]
        ]);
    }

    // ==========================================
    // ⏰ 3. Attendance & Tipsoi Sync
    // ==========================================

    public function todayAttendance(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);
        
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $attendances = Attendance::with('user:id,name,email,emp_id,photo')
            ->where('date', $selectedDate)
            ->where('company_id', $company->id)
            ->get();

        return response()->json(['status' => true, 'attendanceList' => $attendances]);
    }

    public function syncTipsoi()
    {
        $this->ensureFullAccess(request());
        Artisan::call('tipsoi:sync-attendance');
        return response()->json(['status' => true, 'message' => trim(Artisan::output()) ?: 'Tipsoi attendance synced successfully!']);
    }

    public function approveLate(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $attendance = Attendance::findOrFail($id);

        if (!$request->user()->hasRole('Super Admin') && $attendance->company_id !== $request->user()->company_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
        }

        $attendance->update(['is_late_approved' => true]);
        return response()->json(['status' => true, 'message' => 'Late arrival approved successfully! Fine waived.']);
    }

    // ==========================================
    // 👨‍💻 4. Employee Management
    // ==========================================

    public function employees(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $query = User::where('company_id', $company->id)->whereDoesntHave('roles', function ($q) {
            $q->whereIn('name', ['Super Admin', 'Company Admin']);
        });

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return response()->json(['status' => true, 'employees' => $query->with('roles')->latest()->get()]);
    }

    // 🟢 FIXED: Exact replication of EmployeeController@show calculations
    public function employeeDetails(Request $request, $id)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $employee = User::with('roles')->where('company_id', $company->id)->findOrFail($id);

        $candidateData = Candidate::with('assessment')->where('email', $employee->email)->where('company_id', $company->id)->first();
        
        $globalIQ = Question::getGlobalIQQuestions();
        $companyQuestions = Question::where('company_id', $company->id)->get()->toArray();
        $questions = array_merge($globalIQ, $companyQuestions);

        $filterDate = $request->input('month_year', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($filterDate);
        $month = $parsedDate->month;
        $year = $parsedDate->year;

        $attendances = Attendance::where('user_id', $employee->id)->whereMonth('date', $month)->whereYear('date', $year)->get()->keyBy('date');
        $approvedLeaves = Leave::where('user_id', $employee->id)->where('status', 'approved')
            ->where(function($query) use ($month, $year) {
                $query->whereMonth('start_date', $month)->orWhereMonth('end_date', $month);
            })->get();

        $leaveDates = [];
        foreach ($approvedLeaves as $leave) {
            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
                if ($date->month == $month && $date->year == $year) {
                    $leaveDates[$date->toDateString()] = $leave->leave_type;
                }
            }
        }

        $startOfMonth = $parsedDate->copy()->startOfMonth();
        $endOfMonth = $parsedDate->copy()->endOfMonth();
        $today = Carbon::today();
        $endDateToCalc = ($parsedDate->isCurrentMonth()) ? ($today->lt($endOfMonth) ? $today : $endOfMonth) : $endOfMonth;

        $completeAttendanceList = [];
        $presentCount = 0; $lateCount = 0; $absentCount = 0; $leaveCount = 0;

        for ($date = $startOfMonth->copy(); $date->lte($endDateToCalc); $date->addDay()) {
            $dateString = $date->toDateString();
            if (isset($attendances[$dateString])) {
                $att = $attendances[$dateString];
                if ($att->status === 'present') $presentCount++;
                elseif ($att->status === 'late') $lateCount++;
                
                $completeAttendanceList[] = ['id' => $att->id, 'date' => $dateString, 'check_in' => $att->check_in, 'check_out' => $att->check_out, 'status' => $att->status, 'late_reason' => $att->late_reason, 'is_late_approved' => $att->is_late_approved];
            } elseif (isset($leaveDates[$dateString])) {
                $leaveCount++;
                $completeAttendanceList[] = ['id' => null, 'date' => $dateString, 'check_in' => null, 'check_out' => null, 'status' => 'leave', 'late_reason' => null, 'is_late_approved' => false];
            } else {
                $absentCount++;
                $completeAttendanceList[] = ['id' => null, 'date' => $dateString, 'check_in' => null, 'check_out' => null, 'status' => 'absent', 'late_reason' => null, 'is_late_approved' => false];
            }
        }

        $completeAttendanceList = collect($completeAttendanceList)->sortByDesc('date')->values();
        $attSummary = ['month_name' => $parsedDate->format('F Y'), 'present' => $presentCount, 'late' => $lateCount, 'absent' => $absentCount, 'leave' => $leaveCount];

        $savedPayroll = Payroll::where('user_id', $employee->id)->where('month_year', $filterDate)->first();
        $basicSalary = (float) ($employee->basic_salary ?? 0);
        $dayCount = 30;
        $perDaySalary = $basicSalary > 0 ? ($basicSalary / $dayCount) : 0;

        $unapprovedLateCount = collect($completeAttendanceList)->filter(fn($att) => $att['status'] === 'late' && !$att['is_late_approved'])->count();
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

        $payroll = [
            'is_saved'              => (bool) $savedPayroll,
            'updated_at_formatted'  => $savedPayroll ? $savedPayroll->updated_at->format('d M Y, h:i A') : null,
            'month_name'            => $parsedDate->format('F Y'),
            'month_only'            => $parsedDate->format('F'),
            'month_year'            => $filterDate,
            'day_count'             => $savedPayroll ? $savedPayroll->day_count : $dayCount,
            'active_days'           => $savedPayroll ? $savedPayroll->active_days : $activeDays,
            'late_days'             => $savedPayroll ? $savedPayroll->late_days : $unapprovedLateCount,
            'leave_days'            => $savedPayroll ? $savedPayroll->leave_days : $leaveCount,
            'leave_days_hold'       => $savedPayroll ? $savedPayroll->leave_days_hold : 0,
            'absent_days'           => $savedPayroll ? $savedPayroll->absent_days : $absentCount,
            
            'training_days'         => $savedPayroll ? $savedPayroll->training_days : 0,
            'internship_days'       => $savedPayroll ? $savedPayroll->internship_days : 0,
            'internship_percent'    => $savedPayroll ? (float) $savedPayroll->internship_percent : 80,

            'basic_salary'          => round($basicSalary),
            'received_basic_salary' => $savedPayroll ? (float) $savedPayroll->received_basic_salary : $receivedBasic,
            'attendance_bonus'      => $savedPayroll ? (float) $savedPayroll->attendance_bonus : $autoAttendanceBonus,
            'overtime'              => $savedPayroll ? (float) $savedPayroll->overtime : $overtimeAmount,
            'eid_bonus'             => $savedPayroll ? (float) $savedPayroll->eid_bonus : 0,
            'baby_care_bonus'       => $savedPayroll ? (float) $savedPayroll->baby_care_bonus : 0,
            'upsale_payment'        => $savedPayroll ? (float) $savedPayroll->upsale_payment : 0,
            'training_payment'      => $savedPayroll ? (float) $savedPayroll->training_payment : 0,
            'internship_payment'    => $savedPayroll ? (float) $savedPayroll->internship_payment : 0,

            'pre_payment'           => $savedPayroll ? (float) $savedPayroll->pre_payment : 0,
            'absent_fine'           => $savedPayroll ? (float) $savedPayroll->absent_fine : $autoAbsentAndLateFine,
            'normal_fine'           => $savedPayroll ? (float) $savedPayroll->normal_fine : 0,
            'advance_salary'        => $savedPayroll ? (float) $savedPayroll->advance_salary : 0,

            'upsale_logs'           => $savedPayroll && $savedPayroll->upsale_logs ? $savedPayroll->upsale_logs : [],
            'fine_logs'             => $savedPayroll && $savedPayroll->fine_logs ? $savedPayroll->fine_logs : [],
            'advance_logs'          => $savedPayroll && $savedPayroll->advance_logs ? $savedPayroll->advance_logs : [],

            'payment_address'       => $savedPayroll ? $savedPayroll->payment_address : 'Cash',
            'net_salary'            => $savedPayroll ? (float) $savedPayroll->net_salary : max(0, round($netSalary)),
        ];

        return response()->json([
            'status'        => true, 
            'employee'      => $employee,
            'candidateData' => $candidateData,
            'questions'     => $questions, 
            'attendances'   => $completeAttendanceList,
            'attSummary'    => $attSummary,
            'filterDate'    => $filterDate,
            'payroll'       => $payroll
        ]);
    }

    // 🟢 FIXED: Multipart Data Support (Files Included)
    public function createEmployee(Request $request)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $request->validate([
            'name'              => 'required|string|max:255',
            'email'             => 'required|string|email|max:255|unique:users,email',
            'emp_id'            => 'nullable|string|max:100|unique:users,emp_id',
            'phone'             => 'nullable|string|max:20',
            'designation'       => 'nullable|string|max:255',
            'department'        => 'nullable|string|max:255',
            'basic_salary'      => 'nullable|numeric',
            'shift_type'        => 'required|in:morning,evening,night',
            'is_active'         => 'nullable|boolean',
            'tipsoi_identifier' => 'nullable|string|max:255',
            'rfid'              => 'nullable|string|max:255',
            'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->only('name', 'email', 'phone', 'emp_id', 'designation', 'department', 'basic_salary', 'shift_type', 'is_active', 'tipsoi_identifier', 'rfid');
        
        $plainPassword = $request->password ?? 'password123';
        $data['company_id'] = $company->id;
        $data['password'] = Hash::make($plainPassword);
        $data['emp_id'] = $request->emp_id ?? 'EMP-' . rand(100000, 999999);
        $data['is_active'] = $request->is_active ?? true;

        if ($request->hasFile('resume')) $data['resume_path'] = $request->file('resume')->store('employee_files/resumes', 'public');
        if ($request->hasFile('nid')) $data['nid_path'] = $request->file('nid')->store('employee_files/nids', 'public');
        if ($request->hasFile('certificate')) $data['certificate_path'] = $request->file('certificate')->store('employee_files/certificates', 'public');
        if ($request->hasFile('iq_pdf')) $data['iq_pdf_path'] = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store('employees/photos', 'public');

        $employee = User::create($data);
        $employee->assignRole('Employee');

        $this->syncUserToTipsoi($employee, $request->file('photo'));
        app(EmployeeWebAppSyncService::class)->syncEmployeeCreated($employee->fresh(), $plainPassword);

        return response()->json(['status' => true, 'message' => 'Employee created and synced', 'employee' => $employee]);
    }

    // 🟢 FIXED: Multipart Data Support for Update
    public function updateEmployee(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $employee = User::where('company_id', $company->id)->findOrFail($id);
        
        $request->validate([
            'name'              => 'sometimes|required|string|max:255',
            'email'             => 'sometimes|required|string|email|max:255|unique:users,email,' . $employee->id,
            'emp_id'            => 'sometimes|required|string|max:100',
            'phone'             => 'nullable|string|max:20',
            'designation'       => 'nullable|string|max:255', 
            'department'        => 'nullable|string|max:255', 
            'basic_salary'      => 'nullable|numeric',
            'shift_type'        => 'sometimes|required|in:morning,evening,night',
            'is_active'         => 'sometimes|required|boolean',
            'tipsoi_identifier' => 'nullable|string|max:255',
            'rfid'              => 'nullable|string|max:255',
            'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->only('name', 'email', 'phone', 'emp_id', 'designation', 'department', 'basic_salary', 'shift_type', 'is_active', 'tipsoi_identifier', 'rfid'); 

        if ($request->hasFile('resume')) {
            if ($employee->resume_path) Storage::disk('public')->delete($employee->resume_path);
            $data['resume_path'] = $request->file('resume')->store('employee_files/resumes', 'public');
        }
        if ($request->hasFile('nid')) {
            if ($employee->nid_path) Storage::disk('public')->delete($employee->nid_path);
            $data['nid_path'] = $request->file('nid')->store('employee_files/nids', 'public');
        }
        if ($request->hasFile('certificate')) {
            if ($employee->certificate_path) Storage::disk('public')->delete($employee->certificate_path);
            $data['certificate_path'] = $request->file('certificate')->store('employee_files/certificates', 'public');
        }
        if ($request->hasFile('iq_pdf')) {
            if ($employee->iq_pdf_path) Storage::disk('public')->delete($employee->iq_pdf_path);
            $data['iq_pdf_path'] = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
        }
        if ($request->hasFile('photo')) {
            if ($employee->photo) Storage::disk('public')->delete($employee->photo);
            $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        $previous = [
            'email' => $employee->email,
            'emp_id' => $employee->emp_id,
        ];

        $employee->update($data);
        $this->syncUserToTipsoi($employee, $request->file('photo'));
        app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($employee->fresh(), $previous);

        return response()->json(['status' => true, 'message' => 'Employee updated and synced', 'employee' => $employee]);
    }

    // 🟢 FIXED: Missing Route Added
    public function uploadIqPdf(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $employee = User::where('company_id', $company->id)->findOrFail($id);

        $request->validate([
            'iq_pdf' => 'required|file|mimes:pdf|max:5120',
        ]);

        if ($request->hasFile('iq_pdf')) {
            if ($employee->iq_pdf_path) Storage::disk('public')->delete($employee->iq_pdf_path);
            $path = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
            $employee->update(['iq_pdf_path' => $path]);
            app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($employee->fresh());
        }

        return response()->json(['status' => true, 'message' => 'IQ Test PDF uploaded successfully!', 'path' => $employee->iq_pdf_path]);
    }

    // 🟢 FIXED: Clean up files upon termination
    public function terminateEmployee(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $employee = User::where('company_id', $company->id)->findOrFail($id);

        if ($employee->hasRole('Company Admin') || $employee->hasRole('Admin') || $employee->id === $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Cannot terminate a Company Admin or yourself.'], 403);
        }

        if ($employee->tipsoi_identifier) {
            try {
                $baseUrl = config('services.tipsoi.base_url');
                $apiToken = config('services.tipsoi.api_token');
                if ($baseUrl && $apiToken) {
                    Http::delete("{$baseUrl}/people/{$employee->tipsoi_identifier}", ['api_token' => $apiToken]);
                }
            } catch (\Exception $e) {
                Log::error("Tipsoi API Delete Failed: " . $e->getMessage());
            }
        }

        if ($employee->resume_path) Storage::disk('public')->delete($employee->resume_path);
        if ($employee->nid_path) Storage::disk('public')->delete($employee->nid_path);
        if ($employee->certificate_path) Storage::disk('public')->delete($employee->certificate_path);
        if ($employee->iq_pdf_path) Storage::disk('public')->delete($employee->iq_pdf_path);
        if ($employee->photo) Storage::disk('public')->delete($employee->photo);

        $employee->load(['roles', 'company']);
        $employeeSnapshot = clone $employee;
        $employeeSnapshot->setRelation('roles', $employee->roles);
        $employeeSnapshot->setRelation('company', $employee->company);

        $employee->delete();
        app(EmployeeWebAppSyncService::class)->syncEmployeeDeleted($employeeSnapshot);
        return response()->json(['status' => true, 'message' => 'Employee terminated and removed from Tipsoi.']);
    }

    // ==========================================
    // 💰 5. Payroll Management
    // ==========================================

    public function savePayroll(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $employee = User::where('company_id', $company->id)->findOrFail($id);

        $validated = $request->validate([
            'month_year'            => 'required|string',
            'day_count'             => 'nullable|numeric',
            'active_days'           => 'nullable|numeric',
            'late_days'             => 'nullable|numeric',
            'leave_days'            => 'nullable|numeric',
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
            array_merge($validated, ['company_id' => $company->id, 'basic_salary' => (float) ($employee->basic_salary ?? 0)])
        );

        return response()->json(['status' => true, 'message' => 'Payslip saved & updated successfully!', 'payroll' => $payroll]);
    }

    // ==========================================
    // 🏖️ 6. Leave Management
    // ==========================================

    public function leaves(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $query = Leave::with('user:id,name,photo')->where('company_id', $company->id);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(['status' => true, 'leaves' => $query->latest()->get()]);
    }

    public function updateLeaveStatus(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $request->validate(['status' => 'required|in:approved,rejected']);
        $leave = Leave::where('company_id', $company->id)->findOrFail($id);

        $leave->update(['status' => $request->status]);
        return response()->json(['status' => true, 'message' => "Leave request {$request->status} successfully!"]);
    }

    // ==========================================
    // 🎯 7. Candidates & Recruitment
    // ==========================================

    public function candidates(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $candidates = Candidate::with('assessment')->where('company_id', $company->id)->latest()->get();
        return response()->json(['status' => true, 'candidates' => $candidates]);
    }

    public function updateCandidateStatus(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $candidate = Candidate::where('company_id', $company->id)->findOrFail($id);

        $request->validate(['status' => 'required|string']);
        $candidate->update(['status' => $request->status]);

        return response()->json(['status' => true, 'message' => 'Candidate status updated!']);
    }

    public function approveCandidate(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $candidate = Candidate::where('company_id', $company->id)->findOrFail($id);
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
        $this->syncUserToTipsoi($employee);
        $syncService = app(EmployeeWebAppSyncService::class);
        if ($employee->wasRecentlyCreated) {
            $syncService->syncEmployeeCreated($employee->fresh(), 'password123');
        } else {
            $syncService->syncEmployeeUpdated($employee->fresh(), [], 'password123');
        }

        return response()->json(['status' => true, 'message' => "Candidate approved as Employee!", 'employee' => $employee]);
    }

    // ==========================================
    // 🏢 8. Departments & Positions
    // ==========================================

    // 🟢 FIXED: Added subDepartments relationship
    public function getDepartments(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $departments = Department::with('subDepartments')->where('company_id', $company->id)->whereNull('parent_id')->get();
        return response()->json(['status' => true, 'departments' => $departments]);
    }

    public function createDepartment(Request $request)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $request->validate(['name' => 'required|string']);
        $department = Department::create(['name' => $request->name, 'company_id' => $company->id, 'parent_id' => $request->parent_id ?? null]);
        
        return response()->json(['status' => true, 'department' => $department]);
    }

    public function updateDepartment(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);
        
        $department = Department::where('company_id', $company->id)->findOrFail($id);
        $request->validate(['name' => 'sometimes|required|string', 'parent_id' => 'nullable|exists:departments,id']);
        
        $department->update($request->all());
        return response()->json(['status' => true, 'message' => 'Department updated']);
    }

    public function deleteDepartment(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $department = Department::where('company_id', $company->id)->findOrFail($id);

        Department::where('parent_id', $department->id)->delete();
        $department->delete();
        return response()->json(['status' => true, 'message' => 'Department deleted']);
    }

    public function getPositions(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $positions = Position::where('company_id', $company->id)->latest()->get();
        return response()->json(['status' => true, 'positions' => $positions]);
    }

    public function createPosition(Request $request)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $request->validate(['title' => 'required|string']);
        $position = Position::create(['title' => $request->title, 'company_id' => $company->id, 'is_active' => $request->is_active ?? true]);
        
        return response()->json(['status' => true, 'position' => $position]);
    }

    public function updatePosition(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);
        
        $position = Position::where('company_id', $company->id)->findOrFail($id);

        $request->validate(['title' => 'sometimes|required|string', 'is_active' => 'boolean']);
        $position->update($request->all());

        return response()->json(['status' => true, 'message' => 'Position updated']);
    }

    public function deletePosition(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);
        
        $position = Position::where('company_id', $company->id)->findOrFail($id);
        $position->delete();
        return response()->json(['status' => true, 'message' => 'Position deleted']);
    }

    // ==========================================
    // 🧠 9. Questions (IQ / Tests)
    // ==========================================

    public function getQuestions(Request $request)
    {
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $questions = Question::where('company_id', $company->id)->orWhereNull('company_id')->get();
        return response()->json(['status' => true, 'questions' => $questions]);
    }

    public function createQuestion(Request $request)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);

        $request->validate([
            'question_text' => 'required|string',
            'type'          => 'required|string|in:mcq,text,yes_no,written',
            'category'      => 'required|string',
            'department'    => 'nullable|string'
        ]);

        $question = Question::create([
            'company_id'    => $company->id,
            'question_text' => $request->question_text,
            'type'          => $request->type,
            'category'      => $request->category,
            'department'    => $request->department,
            'options'       => $request->options ? json_encode($request->options) : null,
        ]);

        return response()->json(['status' => true, 'question' => $question]);
    }

    public function deleteQuestion(Request $request, $id)
    {
        $this->ensureFullAccess($request);
        $company = $this->resolveCompany($request);
        if (!$company) return $this->companyNotFoundResponse($request);
        
        $question = Question::where('company_id', $company->id)->findOrFail($id);
        $question->delete();
        
        return response()->json(['status' => true, 'message' => 'Question deleted']);
    }

    // ==========================================
    // 🛠 10. Helpers (Tipsoi Sync)
    // ==========================================

    private function syncUserToTipsoi($employee, $photoFile = null)
    {
        try {
            $baseUrl = config('services.tipsoi.base_url');
            $apiToken = config('services.tipsoi.api_token');

            if ($baseUrl && $apiToken) {
                $apiPayload = [
                    'api_token'                  => $apiToken,
                    'identifier'                 => $employee->tipsoi_identifier ?: $employee->emp_id, 
                    'person_id_3rd_party_device' => $employee->emp_id,                                 
                    'name'                       => $employee->name,
                    'primary_display_text'       => 'Welcome',
                    'secondary_display_text'     => substr($employee->name, 0, 10),
                    'rfid'                       => $employee->rfid ?? ''
                ];

                $httpConnection = Http::asMultipart();
                
                if ($photoFile) {
                    $httpConnection->attach(
                        'image', 
                        file_get_contents($photoFile->path()), 
                        $photoFile->getClientOriginalName()
                    );
                }

                $response = $httpConnection->post("{$baseUrl}/people", $apiPayload);

                if ($response->failed()) {
                    Log::error('Tipsoi Bot API Error Response: ' . $response->body());
                }
            }
        } catch (\Exception $e) {
            Log::error("Tipsoi Bot API Exception: " . $e->getMessage());
        }
    }
}