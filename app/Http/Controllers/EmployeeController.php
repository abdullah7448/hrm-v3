<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use App\Models\Candidate;
use App\Models\Question;
use App\Models\Shift;
use App\Services\EmployeeWebAppSyncService;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmployeeController extends Controller
{
    // ১. Employee List (অ্যাডমিন ভিউ - Active)
    public function index(Request $request)
    {
        return $this->renderEmployeesByStatus($request, 'active');
    }

    // ১.১ Fired Employees List
    public function fired(Request $request)
    {
        return $this->renderEmployeesByStatus($request, 'fired');
    }

    // ১.২ Resigned Employees List
    public function resigned(Request $request)
    {
        return $this->renderEmployeesByStatus($request, 'resigned');
    }

    private function renderEmployeesByStatus(Request $request, string $status)
    {
        $companyId = $this->getActiveCompanyId();

        $query = User::where('company_id', $companyId);

        if ($status === 'active') {
            $query->where(function ($q) {
                $q->where('employment_status', 'active')
                  ->orWhereNull('employment_status');
            });
        } else {
            $query->where('employment_status', $status);
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $employees = $query->with(['roles', 'shift'])->latest()->get();

        $employees->each(function ($emp) {
            $emp->setAttribute('shift_schedule', $emp->resolveShiftSchedule());
        });

        if ($status === 'active' && $employees->isNotEmpty()) {
            $today = \Carbon\Carbon::today()->toDateString();
            $empIds = $employees->pluck('id');

            $todayAttendances = \App\Models\Attendance::whereIn('user_id', $empIds)
                ->where('date', $today)
                ->get()
                ->keyBy('user_id');

            $todayLeaves = \App\Models\Leave::whereIn('user_id', $empIds)
                ->where('status', 'approved')
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->get()
                ->keyBy('user_id');

            $employees->each(function ($emp) use ($todayAttendances, $todayLeaves, $today) {
                $att = $todayAttendances->get($emp->id);
                $leave = $todayLeaves->get($emp->id);
                $schedule = $emp->resolveShiftSchedule();

                if ($att) {
                    $shiftEval = Shift::evaluateAttendance($schedule, $today, $att->check_in, $att->check_out);
                    $emp->setAttribute('today_attendance', array_merge($shiftEval, [
                        'status' => $att->status,
                        'check_in' => $att->check_in,
                        'check_out' => $att->check_out,
                        'working_minutes' => $att->working_minutes,
                        'punch_type' => $att->punch_type,
                    ]));
                } elseif ($leave) {
                    $emp->setAttribute('today_attendance', [
                        'status' => 'leave',
                        'check_in' => null,
                        'check_out' => null,
                        'working_minutes' => null,
                        'punch_type' => null,
                        'leave_type' => $leave->leave_type,
                    ]);
                } else {
                    $emp->setAttribute('today_attendance', [
                        'status' => 'absent',
                        'check_in' => null,
                        'check_out' => null,
                        'working_minutes' => null,
                        'punch_type' => null,
                    ]);
                }
            });
        }

        $company = $companyId ? Company::with(['webApplications' => fn ($q) => $q->where('is_active', true)->select('web_applications.id', 'web_applications.name', 'web_applications.webhook_url')])->find($companyId) : null;

        return Inertia::render('Admin/Employees/Index', [
            'employees' => $employees,
            'filters' => $request->only(['search']),
            'status' => $status,
            'connectedWebApps' => $company ? $company->webApplications : [],
        ]);
    }

    public function syncToWebApps()
    {
        $companyId = $this->getActiveCompanyId();
        $company = Company::find($companyId);

        if (! $company) {
            return back()->with('error', 'No active company selected.');
        }

        $activeApps = $company->webApplications()
            ->where('is_active', true)
            ->whereNotNull('webhook_url')
            ->where('webhook_url', '!=', '')
            ->get();

        if ($activeApps->isEmpty()) {
            return back()->with('error', 'No active web applications with a Webhook URL are linked to this company.');
        }

        $results = app(EmployeeWebAppSyncService::class)->syncCompanyEmployees($company, $activeApps);
        $succeeded = collect($results)->where('success', true)->count();
        $failed = collect($results)->where('success', false)->count();

        if ($failed === 0) {
            return back()->with('success', "All employees synced to {$succeeded} connected web application(s).");
        }

        return back()->with('error', "Sync completed: {$succeeded} succeeded, {$failed} failed.");
    }

    // Update Employee Status (Fire / Resign / Restore to Active)
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,fired,resigned',
        ]);

        $companyId = $this->getActiveCompanyId();
        $employee = User::where('company_id', $companyId)->findOrFail($id);

        if ($employee->hasRole('Company Admin') || $employee->hasRole('Admin') || $employee->id === Auth::id()) {
            return back()->with('error', 'Action Denied: You cannot change the status of a Company Admin or yourself.');
        }

        $isActive = $validated['status'] === 'active';
        $previousStatus = $employee->employment_status ?: 'active';

        $employee->update([
            'employment_status' => $validated['status'],
            'is_active' => $isActive,
        ]);

        if (! $isActive) {
            // Freeze account immediately: clear remember token, DB sessions, and API tokens
            $employee->forceFill(['remember_token' => null])->save();
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $employee->id)->delete();
            $employee->tokens()->delete();
        }

        app(EmployeeWebAppSyncService::class)->syncEmployeeStatusUpdated($employee->fresh(), $previousStatus);

        $messages = [
            'fired' => "{$employee->name} has been moved to Fired Employees and their account is now frozen.",
            'resigned' => "{$employee->name} has been moved to Resigned Employees and their account is now frozen.",
            'active' => "{$employee->name} has been restored to Active Employees and their account is unfrozen.",
        ];

        return back()->with('success', $messages[$validated['status']]);
    }

    // ২. Create Employee
    public function create()
    {
        $companyId = $this->getActiveCompanyId();
        
        $departments = Department::with('subDepartments')
                        ->where('company_id', $companyId)
                        ->whereNull('parent_id')
                        ->get();
                        
        $positions = Position::where('company_id', $companyId)->get();
        $shifts = Shift::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('in_time')
            ->get();

        return Inertia::render('Employee/Create', [
            'departments' => $departments,
            'positions'   => $positions,
            'shifts'      => $shifts,
        ]);
    }

    // ৩. Store Employee
    // public function store(Request $request)
    // {
    //     $companyId = $this->getActiveCompanyId();

    //     $request->validate([
    //         'name'              => 'required|string|max:255',
    //         'email'             => 'required|string|email|max:255|unique:users,email',
    //         'emp_id'            => 'required|string|max:100|unique:users,emp_id',
    //         'phone'             => 'nullable|string|max:20',
    //         'designation'       => 'nullable|string|max:255',
    //         'department'        => 'nullable|string|max:255',
    //         'basic_salary'      => 'nullable|numeric',
    //         'shift_type'        => 'required|in:morning,evening,night',
    //         'is_active'         => 'required|boolean',
    //         'tipsoi_identifier' => 'nullable|string|max:255',
    //         'rfid'              => 'nullable|string|max:255',
    //         'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
    //         'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
    //         'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
    //         'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
    //         'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    //         'joining_date' => 'nullable|date',
    //         'deed_paper'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
    //     ]);

    //     $data = $request->only('name', 'email', 'phone', 'emp_id', 'joining_date',  'designation', 'department', 'deed_paper', 'basic_salary', 'shift_type', 'is_active', 'tipsoi_identifier', 'rfid');
        
    //     $data['company_id'] = $companyId;
    //     $data['password'] = Hash::make('password123');

    //     if ($request->hasFile('resume')) {
    //         $data['resume_path'] = $request->file('resume')->store('employee_files/resumes', 'public');
    //     }
    //     if ($request->hasFile('nid')) {
    //         $data['nid_path'] = $request->file('nid')->store('employee_files/nids', 'public');
    //     }
    //     if ($request->hasFile('certificate')) {
    //         $data['certificate_path'] = $request->file('certificate')->store('employee_files/certificates', 'public');
    //     }
    //     if ($request->hasFile('iq_pdf')) {
    //         $data['iq_pdf_path'] = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
    //     }
    //     if ($request->hasFile('photo')) {
    //         $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
    //     }

    //     $employee = User::create($data);
    //     $employee->assignRole('Employee');

    //     // Tipsoi API Sync for Store
    //     try {
    //         $baseUrl = config('services.tipsoi.base_url');
    //         $apiToken = config('services.tipsoi.api_token');

    //         if ($baseUrl && $apiToken) {
    //             $apiPayload = [
    //                 'api_token'                  => $apiToken,
    //                 'identifier'                 => $employee->tipsoi_identifier ?: $employee->emp_id, 
    //                 'person_id_3rd_party_device' => $employee->emp_id,                                 
    //                 'name'                       => $employee->name,
    //                 'primary_display_text'       => 'Welcome',
    //                 'secondary_display_text'     => substr($employee->name, 0, 10),
    //                 'rfid'                       => $employee->rfid ?? ''
    //             ];

    //             $httpConnection = Http::asMultipart();
                
    //             if ($request->hasFile('photo')) {
    //                 $httpConnection->attach(
    //                     'image', 
    //                     file_get_contents($request->file('photo')->path()), 
    //                     $request->file('photo')->getClientOriginalName()
    //                 );
    //             }

    //             $response = $httpConnection->post("{$baseUrl}/people", $apiPayload);

    //             if ($response->failed()) {
    //                 Log::error('Tipsoi Store API Error Response: ' . $response->body());
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         Log::error("Tipsoi API Store Exception: " . $e->getMessage());
    //     }

    //     return redirect()->route('employees.index')->with('success', 'Employee created and synced successfully.');
    // }

    public function store(Request $request)
    {
        $companyId = $this->getActiveCompanyId();

        $request->validate([
            'name'              => 'required|string|max:255',
            'email'             => 'required|string|email|max:255|unique:users,email',
            'emp_id'            => 'required|string|max:100|unique:users,emp_id',
            'phone'             => 'nullable|string|max:20',
            'designation'       => 'nullable|string|max:255',
            'department'        => 'nullable|string|max:255',
            'basic_salary'      => 'nullable|numeric',
            'shift_id'          => 'nullable|integer|exists:shifts,id',
            'shift_type'        => 'nullable|in:morning,evening,night',
            'is_active'         => 'required|boolean',
            'tipsoi_identifier' => 'nullable|string|max:255',
            'rfid'              => 'nullable|string|max:255',
            'telegram_id'       => 'nullable|string|max:100',
            'joining_date'      => 'nullable|date', // 🟢 Joining Date Rule
            'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'deed_paper'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // 🟢 Deed Paper Rule
        ]);

        $data = $request->only('name', 'email', 'phone', 'emp_id', 'designation', 'department', 'basic_salary', 'shift_type', 'shift_id', 'is_active', 'tipsoi_identifier', 'rfid', 'telegram_id', 'joining_date');

        if (! empty($data['shift_id'])) {
            $selectedShift = Shift::where('company_id', $companyId)->find($data['shift_id']);
            if ($selectedShift) {
                $data['shift_id'] = $selectedShift->id;
                $data['shift_type'] = Shift::inferLegacyShiftType($selectedShift);
            } else {
                $data['shift_id'] = null;
            }
        }
        if (empty($data['shift_type'])) {
            $data['shift_type'] = 'morning';
        }
        
        $data['company_id'] = $companyId;
        $data['password'] = Hash::make('password123');

        // 🟢 Default Joining Date Logic (Jodi form theke na ashe tahole ajker date nibe)
        if (empty($data['joining_date'])) {
            $data['joining_date'] = \Carbon\Carbon::today()->toDateString();
        }

        if ($request->hasFile('resume')) {
            $data['resume_path'] = $request->file('resume')->store('employee_files/resumes', 'public');
        }
        if ($request->hasFile('nid')) {
            $data['nid_path'] = $request->file('nid')->store('employee_files/nids', 'public');
        }
        if ($request->hasFile('certificate')) {
            $data['certificate_path'] = $request->file('certificate')->store('employee_files/certificates', 'public');
        }
        if ($request->hasFile('iq_pdf')) {
            $data['iq_pdf_path'] = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
        }
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }
        // 🟢 Deed Paper Upload
        if ($request->hasFile('deed_paper')) {
            $data['deed_paper_path'] = $request->file('deed_paper')->store('employee_files/deed_papers', 'public');
        }

        $employee = User::create($data);
        $employee->assignRole('Employee');

        app(EmployeeWebAppSyncService::class)->syncEmployeeCreated($employee->fresh(), 'password123');

        // Tipsoi API Sync for Store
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
                
                if ($request->hasFile('photo')) {
                    $httpConnection->attach(
                        'image', 
                        file_get_contents($request->file('photo')->path()), 
                        $request->file('photo')->getClientOriginalName()
                    );
                }

                $response = $httpConnection->post("{$baseUrl}/people", $apiPayload);

                if ($response->failed()) {
                    Log::error('Tipsoi Store API Error Response: ' . $response->body());
                }
            }
        } catch (\Exception $e) {
            Log::error("Tipsoi API Store Exception: " . $e->getMessage());
        }

        return redirect()->route('employees.index')->with('success', 'Employee created and synced successfully.');
    }

    // ৪. Edit Employee
    public function edit($id)
    {
        $companyId = $this->getActiveCompanyId(); 
        $employee = User::where('company_id', $companyId)->findOrFail($id);
        
        $departments = Department::with('subDepartments')
                        ->where('company_id', $companyId)
                        ->whereNull('parent_id')
                        ->get();
                        
        $positions = Position::where('company_id', $companyId)->get();
        $shifts = Shift::where('company_id', $companyId)
            ->orderByDesc('is_active')
            ->orderBy('in_time')
            ->get();

        return Inertia::render('Employee/Edit', [
            'employee'    => $employee,
            'departments' => $departments,
            'positions'   => $positions,
            'shifts'      => $shifts,
        ]);
    }

    // ৫. Update Employee (Full Edit + Quick Salary/Shift Update from Show Page)
    // public function update(Request $request, $id)
    // {
    //     $companyId = $this->getActiveCompanyId(); 
    //     $employee = User::where('company_id', $companyId)->findOrFail($id);

    //     // যদি Show পেজ থেকে শুধু Basic Salary ও Shift আপডেট করা হয়
    //     if (!$request->has('email') && !$request->has('emp_id')) {
    //         $request->validate([
    //             'name'         => 'nullable|string|max:255',
    //             'phone'        => 'nullable|string|max:20',
    //             'basic_salary' => 'nullable|numeric',
    //             'shift_type'   => 'required|in:morning,evening,night',
    //         ]);

    //         $employee->update([
    //             'basic_salary' => $request->basic_salary,
    //             'shift_type'   => $request->shift_type,
    //         ]);

    //         return back()->with('success', 'Salary & Shift updated successfully!');
    //     }

    //     $request->validate([
    //         'name'              => 'required|string|max:255',
    //         'email'             => 'required|string|email|max:255|unique:users,email,' . $employee->id,
    //         'emp_id'            => 'required|string|max:100',
    //         'phone'             => 'nullable|string|max:20',
    //         'designation'       => 'nullable|string|max:255', 
    //         'department'        => 'nullable|string|max:255', 
    //         'basic_salary'      => 'nullable|numeric',
    //         'shift_type'        => 'required|in:morning,evening,night',
    //         'is_active'         => 'required|boolean',
    //         'tipsoi_identifier' => 'nullable|string|max:255',
    //         'rfid'              => 'nullable|string|max:255',
    //         'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
    //         'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
    //         'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
    //         'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
    //         'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    //     ]);

    //     $data = $request->only('name', 'email', 'phone', 'emp_id', 'designation', 'department', 'basic_salary', 'shift_type', 'is_active', 'tipsoi_identifier', 'rfid'); 

    //     if ($request->hasFile('resume')) {
    //         if ($employee->resume_path) Storage::disk('public')->delete($employee->resume_path);
    //         $data['resume_path'] = $request->file('resume')->store('employee_files/resumes', 'public');
    //     }
    //     if ($request->hasFile('nid')) {
    //         if ($employee->nid_path) Storage::disk('public')->delete($employee->nid_path);
    //         $data['nid_path'] = $request->file('nid')->store('employee_files/nids', 'public');
    //     }
    //     if ($request->hasFile('certificate')) {
    //         if ($employee->certificate_path) Storage::disk('public')->delete($employee->certificate_path);
    //         $data['certificate_path'] = $request->file('certificate')->store('employee_files/certificates', 'public');
    //     }
    //     if ($request->hasFile('iq_pdf')) {
    //         if ($employee->iq_pdf_path) Storage::disk('public')->delete($employee->iq_pdf_path);
    //         $data['iq_pdf_path'] = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
    //     }
    //     if ($request->hasFile('photo')) {
    //         if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
    //             Storage::disk('public')->delete($employee->photo);
    //         }
    //         $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
    //     }

    //     $employee->update($data);

    //     try {
    //         $baseUrl = config('services.tipsoi.base_url');
    //         $apiToken = config('services.tipsoi.api_token');

    //         if ($baseUrl && $apiToken) {
    //             $apiPayload = [
    //                 'api_token'                  => $apiToken,
    //                 'identifier'                 => $employee->tipsoi_identifier ?: $employee->emp_id,
    //                 'person_id_3rd_party_device' => $employee->emp_id,
    //                 'name'                       => $employee->name,
    //                 'primary_display_text'       => 'Welcome',
    //                 'secondary_display_text'     => substr($employee->name, 0, 10),
    //                 'rfid'                       => $employee->rfid ?? ''
    //             ];

    //             $httpConnection = Http::asMultipart();
                
    //             if ($request->hasFile('photo')) {
    //                 $httpConnection->attach(
    //                     'image', 
    //                     file_get_contents($request->file('photo')->path()), 
    //                     $request->file('photo')->getClientOriginalName()
    //                 );
    //             }

    //             $response = $httpConnection->post("{$baseUrl}/people", $apiPayload);

    //             if ($response->failed()) {
    //                 Log::error('Tipsoi Update API Error Response: ' . $response->body());
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         Log::error("Tipsoi API Update Exception: " . $e->getMessage());
    //     }

    //     return redirect()->route('employees.index')->with('success', 'Employee updated and synced successfully.');
    // }

    public function update(Request $request, $id)
    {
        $companyId = $this->getActiveCompanyId(); 
        $employee = User::where('company_id', $companyId)->findOrFail($id);

        // Quick Salary/Shift Update from Show Page
        if (!$request->has('email') && !$request->has('emp_id')) {
            $request->validate([
                'name'         => 'nullable|string|max:255',
                'phone'        => 'nullable|string|max:20',
                'basic_salary' => 'nullable|numeric',
                'shift_id'     => 'nullable|integer|exists:shifts,id',
                'shift_type'   => 'nullable|in:morning,evening,night',
            ]);

            $previous = [
                'email' => $employee->email,
                'emp_id' => $employee->emp_id,
            ];

            $quickUpdate = [
                'basic_salary' => $request->basic_salary,
            ];

            if ($request->filled('shift_id')) {
                $selectedShift = Shift::where('company_id', $companyId)->find($request->shift_id);
                if ($selectedShift) {
                    $quickUpdate['shift_id'] = $selectedShift->id;
                    $quickUpdate['shift_type'] = Shift::inferLegacyShiftType($selectedShift);
                }
            } elseif ($request->filled('shift_type')) {
                $quickUpdate['shift_type'] = $request->shift_type;
            }

            $employee->update($quickUpdate);

            app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($employee->fresh(), $previous);

            return back()->with('success', 'Salary & Shift updated successfully!');
        }

        $request->validate([
            'name'              => 'required|string|max:255',
            'email'             => 'required|string|email|max:255|unique:users,email,' . $employee->id,
            'emp_id'            => 'required|string|max:100',
            'phone'             => 'nullable|string|max:20',
            'designation'       => 'nullable|string|max:255', 
            'department'        => 'nullable|string|max:255', 
            'basic_salary'      => 'nullable|numeric',
            'shift_id'          => 'nullable|integer|exists:shifts,id',
            'shift_type'        => 'nullable|in:morning,evening,night',
            'is_active'         => 'required|boolean',
            'tipsoi_identifier' => 'nullable|string|max:255',
            'rfid'              => 'nullable|string|max:255',
            'telegram_id'       => 'nullable|string|max:100',
            'joining_date'      => 'nullable|date', // 🟢 Joining Date Rule
            'resume'            => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'nid'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'certificate'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'iq_pdf'            => 'nullable|file|mimes:pdf|max:5120',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'deed_paper'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // 🟢 Deed Paper Rule
        ]);

        $data = $request->only('name', 'email', 'phone', 'emp_id', 'designation', 'department', 'basic_salary', 'shift_type', 'shift_id', 'is_active', 'tipsoi_identifier', 'rfid', 'telegram_id', 'joining_date');

        if (! empty($data['shift_id'])) {
            $selectedShift = Shift::where('company_id', $companyId)->find($data['shift_id']);
            if ($selectedShift) {
                $data['shift_id'] = $selectedShift->id;
                $data['shift_type'] = Shift::inferLegacyShiftType($selectedShift);
            } else {
                $data['shift_id'] = null;
            }
        } elseif (array_key_exists('shift_id', $data) && $data['shift_id'] === '') {
            $data['shift_id'] = null;
        }
        if (empty($data['shift_type'])) {
            $data['shift_type'] = $employee->shift_type ?: 'morning';
        }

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
            if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
                Storage::disk('public')->delete($employee->photo);
            }
            $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }
        // 🟢 Deed Paper Update Logic
        if ($request->hasFile('deed_paper')) {
            if ($employee->deed_paper_path && Storage::disk('public')->exists($employee->deed_paper_path)) {
                Storage::disk('public')->delete($employee->deed_paper_path);
            }
            $data['deed_paper_path'] = $request->file('deed_paper')->store('employee_files/deed_papers', 'public');
        }

        $previous = [
            'email' => $employee->email,
            'emp_id' => $employee->emp_id,
        ];

        $employee->update($data);

        app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($employee->fresh(), $previous);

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
                
                if ($request->hasFile('photo')) {
                    $httpConnection->attach(
                        'image', 
                        file_get_contents($request->file('photo')->path()), 
                        $request->file('photo')->getClientOriginalName()
                    );
                }

                $response = $httpConnection->post("{$baseUrl}/people", $apiPayload);

                if ($response->failed()) {
                    Log::error('Tipsoi Update API Error Response: ' . $response->body());
                }
            }
        } catch (\Exception $e) {
            Log::error("Tipsoi API Update Exception: " . $e->getMessage());
        }

        return redirect()->route('employees.index')->with('success', 'Employee updated and synced successfully.');
    }

    // ৬. Upload IQ Test Result PDF (For Manual / Existing Employees)
    public function uploadIqPdf(Request $request, $id)
    {
        $companyId = $this->getActiveCompanyId();
        $employee = User::where('company_id', $companyId)->findOrFail($id);

        $request->validate([
            'iq_pdf' => 'required|file|mimes:pdf|max:5120', // Max 5MB PDF
        ]);

        if ($request->hasFile('iq_pdf')) {
            if ($employee->iq_pdf_path && Storage::disk('public')->exists($employee->iq_pdf_path)) {
                Storage::disk('public')->delete($employee->iq_pdf_path);
            }
            $path = $request->file('iq_pdf')->store('employee_files/iq_tests', 'public');
            $employee->update(['iq_pdf_path' => $path]);
            app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($employee->fresh());
        }

        return back()->with('success', 'IQ Test PDF uploaded successfully!');
    }

    // ৭. Terminate Employee
    // public function terminate($id)
    // {
    //     $companyId = $this->getActiveCompanyId();
    //     $employee = User::where('company_id', $companyId)->findOrFail($id);

    //     if ($employee->hasRole('Company Admin') || $employee->hasRole('Admin') || $employee->id === Auth::id()) {
    //         return redirect()->route('employees.index')->with('error', 'Action Denied: You cannot terminate a Company Admin or yourself.');
    //     }

    //     if ($employee->tipsoi_identifier) {
    //         try {
    //             $baseUrl = config('services.tipsoi.base_url');
    //             $apiToken = config('services.tipsoi.api_token');
                
    //             if ($baseUrl && $apiToken) {
    //                 Http::delete("{$baseUrl}/people/{$employee->tipsoi_identifier}", [
    //                     'api_token' => $apiToken
    //                 ]);
    //             }
    //         } catch (\Exception $e) {
    //             Log::error("Tipsoi API Delete Failed: " . $e->getMessage());
    //         }
    //     }

    //     if ($employee->resume_path && Storage::disk('public')->exists($employee->resume_path)) Storage::disk('public')->delete($employee->resume_path);
    //     if ($employee->nid_path && Storage::disk('public')->exists($employee->nid_path)) Storage::disk('public')->delete($employee->nid_path);
    //     if ($employee->certificate_path && Storage::disk('public')->exists($employee->certificate_path)) Storage::disk('public')->delete($employee->certificate_path);
    //     if ($employee->iq_pdf_path && Storage::disk('public')->exists($employee->iq_pdf_path)) Storage::disk('public')->delete($employee->iq_pdf_path);
    //     if ($employee->photo && Storage::disk('public')->exists($employee->photo)) Storage::disk('public')->delete($employee->photo);

    //     $employee->delete();

    //     return redirect()->route('employees.index')->with('success', 'Employee terminated and removed from Tipsoi.');
    // }
    public function terminate($id)
    {
        $companyId = $this->getActiveCompanyId();
        $employee = User::where('company_id', $companyId)->findOrFail($id);

        if ($employee->hasRole('Company Admin') || $employee->hasRole('Admin') || $employee->id === Auth::id()) {
            return back()->with('error', 'Action Denied: You cannot delete a Company Admin or yourself.');
        }

        if ($employee->tipsoi_identifier) {
            try {
                $baseUrl = config('services.tipsoi.base_url');
                $apiToken = config('services.tipsoi.api_token');
                
                if ($baseUrl && $apiToken) {
                    Http::delete("{$baseUrl}/people/{$employee->tipsoi_identifier}", [
                        'api_token' => $apiToken
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Tipsoi API Delete Failed: " . $e->getMessage());
            }
        }

        if ($employee->resume_path && Storage::disk('public')->exists($employee->resume_path)) Storage::disk('public')->delete($employee->resume_path);
        if ($employee->nid_path && Storage::disk('public')->exists($employee->nid_path)) Storage::disk('public')->delete($employee->nid_path);
        if ($employee->certificate_path && Storage::disk('public')->exists($employee->certificate_path)) Storage::disk('public')->delete($employee->certificate_path);
        if ($employee->iq_pdf_path && Storage::disk('public')->exists($employee->iq_pdf_path)) Storage::disk('public')->delete($employee->iq_pdf_path);
        if ($employee->photo && Storage::disk('public')->exists($employee->photo)) Storage::disk('public')->delete($employee->photo);
        
        // 🟢 Deed Paper Delete Logic
        if ($employee->deed_paper_path && Storage::disk('public')->exists($employee->deed_paper_path)) {
            Storage::disk('public')->delete($employee->deed_paper_path);
        }

        $employee->load(['roles', 'company']);
        $employeeSnapshot = clone $employee;
        $employeeSnapshot->setRelation('roles', $employee->roles);
        $employeeSnapshot->setRelation('company', $employee->company);

        $employee->delete();

        app(EmployeeWebAppSyncService::class)->syncEmployeeDeleted($employeeSnapshot);

        return back()->with('success', 'Employee deleted permanently and removed from Tipsoi.');
    }

    // ৮. Show Employee Digital Profile (With Funnel IQ Questions & Payroll)
    public function show(\Illuminate\Http\Request $request, $id)
    {
        $companyId = $this->getActiveCompanyId();

        $employee = \App\Models\User::with(['roles', 'shift'])->where('company_id', $companyId)->findOrFail($id);
        $employeeShift = $employee->resolveShiftSchedule();
        $companyShifts = Shift::where('company_id', $companyId)
            ->orderByDesc('is_active')
            ->orderBy('in_time')
            ->get();

        // 🟢 ফানেল থেকে আসা ক্যান্ডিডেটের ক্ষেত্রে assessment রিলেশনশিপসহ ডাটা আনা হলো
        $candidateData = \App\Models\Candidate::with('assessment')
                                            ->where('email', $employee->email)
                                            ->where('company_id', $companyId)
                                            ->first();

        // 🟢 IQ টেস্টের প্রশ্নগুলো আনা হলো (যাতে ফানেলের উত্তরগুলোর সাথে ম্যাপ করা যায়)
        $globalIQ = \App\Models\Question::getGlobalIQQuestions();
        $companyQuestions = \App\Models\Question::where('company_id', $companyId)->get()->toArray();
        $questions = array_merge($globalIQ, $companyQuestions);

        $filterDate = $request->input('month_year', \Carbon\Carbon::now()->format('Y-m'));
        $parsedDate = preg_match('/^\d{4}-\d{2}$/', (string) $filterDate)
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $filterDate . '-01')->startOfDay()
            : \Carbon\Carbon::parse($filterDate)->startOfMonth();
        $month = $parsedDate->month;
        $year = $parsedDate->year;

        // 1. Oi maser attendance record ana
        $attendances = \App\Models\Attendance::where('user_id', $employee->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get()
            ->keyBy('date');

        // 2. Approved leaves ana
        $approvedLeaves = \App\Models\Leave::where('user_id', $employee->id)
            ->where('status', 'approved')
            ->where(function($query) use ($month, $year) {
                $query->whereMonth('start_date', $month)
                      ->orWhereMonth('end_date', $month);
            })
            ->get();

        $leaveDates = [];
        foreach ($approvedLeaves as $leave) {
            $period = \Carbon\CarbonPeriod::create($leave->start_date, $leave->end_date);
            foreach ($period as $date) {
                if ($date->month == $month && $date->year == $year) {
                    $leaveDates[$date->toDateString()] = $leave->leave_type;
                }
            }
        }

        // 3. Full month reconciliation
        $startOfMonth = $parsedDate->copy()->startOfMonth();
        $endOfMonth = $parsedDate->copy()->endOfMonth();
        $today = \Carbon\Carbon::today();
        
        $endDateToCalc = ($parsedDate->isCurrentMonth()) ? ($today->lt($endOfMonth) ? $today : $endOfMonth) : $endOfMonth;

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

                $workingMinutes = $att->working_minutes;
                if ($workingMinutes === null && $att->check_in && $att->check_out) {
                    $workingMinutes = (int) round(
                        \Carbon\Carbon::parse($dateString . ' ' . $att->check_in)
                            ->diffInMinutes(\Carbon\Carbon::parse($dateString . ' ' . $att->check_out))
                    );
                }

                $shiftEval = Shift::evaluateAttendance($employeeShift, $dateString, $att->check_in, $att->check_out);

                $completeAttendanceList[] = array_merge($shiftEval, [
                    'id' => $att->id,
                    'date' => $dateString,
                    'check_in' => $att->check_in,
                    'check_out' => $att->check_out,
                    'working_minutes' => $workingMinutes ? (int) $workingMinutes : null,
                    'punch_type' => $att->punch_type,
                    'device_identifier' => $att->device_identifier,
                    'status' => $att->status,
                    'leave_type' => null,
                    'late_reason' => $att->late_reason,
                    'is_late_approved' => $att->is_late_approved,
                ]);
            } elseif (isset($leaveDates[$dateString])) {
                $leaveCount++;
                $completeAttendanceList[] = [
                    'id' => null,
                    'date' => $dateString,
                    'check_in' => null,
                    'check_out' => null,
                    'working_minutes' => null,
                    'punch_type' => null,
                    'device_identifier' => null,
                    'status' => 'leave',
                    'leave_type' => $leaveDates[$dateString],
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
                    'working_minutes' => null,
                    'punch_type' => null,
                    'device_identifier' => null,
                    'status' => 'absent',
                    'leave_type' => null,
                    'late_reason' => null,
                    'is_late_approved' => false,
                ];
            }
        }

        $completeAttendanceList = collect($completeAttendanceList)->sortByDesc('date')->values();

        $attSummary = [
            'month_name' => $parsedDate->format('F Y'),
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
            'leave' => $leaveCount,
        ];

        // 4. Payroll Calculation
        $savedPayroll = \App\Models\Payroll::where('user_id', $employee->id)
            ->where('month_year', $filterDate)
            ->first();

        $basicSalary = (float) ($employee->basic_salary ?? 0);
        $dayCount = $parsedDate->daysInMonth; // Auto 28, 29, 30, or 31 based on selected month
        $perDaySalary = $basicSalary > 0 ? ($basicSalary / $dayCount) : 0;

        $unapprovedLateCount = collect($completeAttendanceList)->filter(function($att) {
            return $att['status'] === 'late' && !$att['is_late_approved'];
        })->count();

        $allowedLeave = 4;
        $countedLeaves = min($leaveCount, $allowedLeave);
        $extraUnapprovedLeaves = max(0, $leaveCount - $allowedLeave);

        $activeDays = $presentCount + $lateCount + $countedLeaves;

        $unusedLeaveDays = max(0, $allowedLeave - $leaveCount);
        $overtimeAmount = ($activeDays >= 15) ? floor(($unusedLeaveDays * $perDaySalary) + 0.0001) : 0;

        $baseAttendanceBonus = 2000;
        $fullBonusThreshold = max(1, $dayCount - $allowedLeave);
        $autoAttendanceBonus = ($activeDays >= $fullBonusThreshold) 
            ? $baseAttendanceBonus 
            : round(($baseAttendanceBonus / $dayCount) * $activeDays);

        $latePenaltyDays = 0;
        if ($unapprovedLateCount > 3) {
            $latePenaltyDays = ceil(($unapprovedLateCount - 3) / 3);
        }
        $autoAbsentAndLateFine = round(($latePenaltyDays + $extraUnapprovedLeaves) * $perDaySalary);

        $receivedBasic = ($activeDays >= $dayCount)
            ? round($basicSalary)
            : floor(($activeDays * $perDaySalary) + 0.0001);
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

        // Today's live attendance summary for the profile sidebar
        $todayStr = $today->toDateString();
        $todayRecord = \App\Models\Attendance::where('user_id', $employee->id)
            ->where('date', $todayStr)
            ->first();
        $todayLeaveRecord = ! $todayRecord
            ? \App\Models\Leave::where('user_id', $employee->id)
                ->where('status', 'approved')
                ->where('start_date', '<=', $todayStr)
                ->where('end_date', '>=', $todayStr)
                ->first()
            : null;

        $todayAttendance = $todayRecord ? array_merge(
            Shift::evaluateAttendance($employeeShift, $todayStr, $todayRecord->check_in, $todayRecord->check_out),
            [
                'date' => $todayStr,
                'status' => $todayRecord->status,
                'check_in' => $todayRecord->check_in,
                'check_out' => $todayRecord->check_out,
                'working_minutes' => $todayRecord->working_minutes,
                'punch_type' => $todayRecord->punch_type,
            ]
        ) : array_merge(
            Shift::evaluateAttendance($employeeShift, $todayStr, null, null),
            [
                'date' => $todayStr,
                'status' => $todayLeaveRecord ? 'leave' : 'absent',
                'check_in' => null,
                'check_out' => null,
                'working_minutes' => null,
                'punch_type' => null,
                'leave_type' => $todayLeaveRecord?->leave_type,
            ]
        );

        return inertia('Admin/Employees/Show', [
            'employee'        => $employee,
            'employeeShift'   => $employeeShift,
            'shifts'          => $companyShifts,
            'candidateData'   => $candidateData,
            'questions'       => $questions, // 🟢 IQ প্রশ্নগুলো ভিউতে পাঠানো হলো
            'attendances'     => $completeAttendanceList,
            'attSummary'      => $attSummary,
            'todayAttendance' => $todayAttendance,
            'filterDate'      => $filterDate,
            'payroll'         => $payroll, 
        ]);
    }

    // ৯. Save or Update Dynamic Monthly Payslip Data
    public function savePayroll(\Illuminate\Http\Request $request, $id)
    {
        $companyId = $this->getActiveCompanyId();
        $employee = \App\Models\User::where('company_id', $companyId)->findOrFail($id);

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

        $defaultDayCount = preg_match('/^\d{4}-\d{2}$/', (string) $validated['month_year'])
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $validated['month_year'] . '-01')->daysInMonth
            : \Carbon\Carbon::parse($validated['month_year'])->daysInMonth;

        \App\Models\Payroll::updateOrCreate(
            [
                'user_id'    => $employee->id,
                'month_year' => $validated['month_year'],
            ],
            [
                'company_id'            => $companyId,
                'basic_salary'          => (float) ($employee->basic_salary ?? 0),
                'day_count'             => (int) ($validated['day_count'] ?? $defaultDayCount),
                'active_days'           => (int) ($validated['active_days'] ?? 0),
                'late_days'             => (int) ($validated['late_days'] ?? 0),
                'leave_days'            => (int) ($validated['leave_days'] ?? 0),
                'leave_days_hold'       => (int) ($validated['leave_days_hold'] ?? 0),
                'absent_days'           => (int) ($validated['absent_days'] ?? 0),
                'training_days'         => (int) ($validated['training_days'] ?? 0),
                'internship_days'       => (int) ($validated['internship_days'] ?? 0),
                'internship_percent'    => (float) ($validated['internship_percent'] ?? 80),
                'received_basic_salary' => (float) ($validated['received_basic_salary'] ?? 0),
                'attendance_bonus'      => (float) ($validated['attendance_bonus'] ?? 0),
                'overtime'              => (float) ($validated['overtime'] ?? 0),
                'eid_bonus'             => (float) ($validated['eid_bonus'] ?? 0),
                'baby_care_bonus'       => (float) ($validated['baby_care_bonus'] ?? 0),
                'upsale_payment'        => (float) ($validated['upsale_payment'] ?? 0),
                'training_payment'      => (float) ($validated['training_payment'] ?? 0),
                'internship_payment'    => (float) ($validated['internship_payment'] ?? 0),
                'pre_payment'           => (float) ($validated['pre_payment'] ?? 0),
                'absent_fine'           => (float) ($validated['absent_fine'] ?? 0),
                'normal_fine'           => (float) ($validated['normal_fine'] ?? 0),
                'advance_salary'        => (float) ($validated['advance_salary'] ?? 0),
                'upsale_logs'           => $validated['upsale_logs'] ?? [],
                'fine_logs'             => $validated['fine_logs'] ?? [],
                'advance_logs'          => $validated['advance_logs'] ?? [],
                'payment_address'       => $validated['payment_address'] ?: 'Cash',
                'net_salary'            => (float) ($validated['net_salary'] ?? 0),
            ]
        );

        return back()->with('success', 'Payslip saved & updated successfully!');
    }

    public function sendMail($id)
    {
        $employee = User::findOrFail($id);

        if (!$employee->email) {
            return back()->with('error', 'This employee does not have an email address.');
        }

        $template = \App\Models\EmailTemplate::where('key', 'employee_mail')->first();
        $subject = $template?->subject ?? 'Important Notice';
        $body = $template?->body ?? "Hello {name},\n\nThis is a notification from the HR team.\n\nBest regards.";

        $replacements = [
            '{name}' => $employee->name ?? '',
            '{email}' => $employee->email ?? '',
        ];

        $subject = strtr($subject, $replacements);
        $body = strtr($body, $replacements);

        try {
            \Illuminate\Support\Facades\Mail::to($employee->email, $employee->name)
                ->send(new \App\Mail\EmployeeCustomMail($subject, $body, $employee->name ?? ''));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Employee mail failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to send mail: ' . $e->getMessage());
        }

        return back()->with('success', "Mail sent to {$employee->name} ({$employee->email})!");
    }
}