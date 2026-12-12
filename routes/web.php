<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\WebApplicationController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\CandidateFunnelController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BiometricController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\LeaveController;
use Inertia\Inertia;

// ==========================================
// Public Routes
// ==========================================
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
    ]);
})->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');


// ==========================================
// 1. Super Admin Routes (Master Access)
// ==========================================
Route::prefix('companies')->middleware(['auth', 'verified', 'role:Super Admin'])->name('companies.')->group(function () {
    Route::get('/', [CompanyController::class, 'index'])->name('index');
    Route::get('/create', [CompanyController::class, 'create'])->name('create');
    Route::post('/', [CompanyController::class, 'store'])->name('store');

    Route::get('/{company}/manage', [CompanyController::class, 'manageCompany'])->name('manage');
    Route::post('/exit-management', [CompanyController::class, 'exitManagement'])->name('exit');
    
    Route::get('/{company}/edit', [CompanyController::class, 'edit'])->name('edit');
    Route::put('/{company}', [CompanyController::class, 'update'])->name('update');
    Route::post('/{company}/sync-web-apps', [CompanyController::class, 'syncWebApps'])->name('sync-web-apps');
    Route::delete('/{company}', [CompanyController::class, 'destroy'])->name('destroy');
});

// Super Admin: External Web Applications Registry & Sync Management
Route::prefix('web-applications')->middleware(['auth', 'verified', 'role:Super Admin'])->name('web-applications.')->group(function () {
    Route::get('/', [WebApplicationController::class, 'index'])->name('index');
    Route::get('/create', [WebApplicationController::class, 'create'])->name('create');
    Route::post('/', [WebApplicationController::class, 'store'])->name('store');
    Route::get('/{webApplication}/edit', [WebApplicationController::class, 'edit'])->name('edit');
    Route::put('/{webApplication}', [WebApplicationController::class, 'update'])->name('update');
    Route::delete('/{webApplication}', [WebApplicationController::class, 'destroy'])->name('destroy');
    Route::post('/{webApplication}/toggle-status', [WebApplicationController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('/{webApplication}/test', [WebApplicationController::class, 'testConnection'])->name('test');
    Route::post('/{webApplication}/sync-all', [WebApplicationController::class, 'syncAll'])->name('sync-all');
    Route::get('/{webApplication}/logs', [WebApplicationController::class, 'logs'])->name('logs');
    Route::post('/logs/{log}/retry', [WebApplicationController::class, 'retryLog'])->name('logs.retry');
});

// Super Admin: System Settings (Logo & Branding)
Route::prefix('system-settings')->middleware(['auth', 'verified', 'role:Super Admin'])->name('system-settings.')->group(function () {
    Route::get('/', [SystemSettingController::class, 'index'])->name('index');
    Route::post('/', [SystemSettingController::class, 'update'])->name('update');
});


// ==========================================
// 2. Company Admin & Super Admin Routes (HR Management)
// ==========================================
Route::middleware(['auth', 'verified', 'role:Company Admin|Super Admin'])->group(function () {
    
    Route::get('/applications', [CandidateController::class, 'index'])->name('applications.index');
    Route::post('/applications/{candidate}/approve', [CandidateController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{candidate}/status', [CandidateController::class, 'updateStatus'])->name('applications.update_status');
    
    // Employee Management Routes
    Route::get('/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/fired', [\App\Http\Controllers\EmployeeController::class, 'fired'])->name('employees.fired');
    Route::get('/employees/resigned', [\App\Http\Controllers\EmployeeController::class, 'resigned'])->name('employees.resigned');
    Route::post('/employees/sync-web-apps', [\App\Http\Controllers\EmployeeController::class, 'syncToWebApps'])->name('employees.sync-web-apps');
    Route::get('/employees/create', [\App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create'); // Create Page (অবশ্যই {id} এর উপরে থাকবে)
    Route::post('/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store'); // Store Data
    Route::post('/employees/{id}/upload-iq-pdf', [\App\Http\Controllers\EmployeeController::class, 'uploadIqPdf'])->name('employees.upload-iq-pdf');
    Route::get('/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'show'])->name('employees.show'); 
    Route::get('/employees/{id}/edit', [\App\Http\Controllers\EmployeeController::class, 'edit'])->name('employees.edit'); // Edit Page
    Route::put('/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'update'])->name('employees.update'); // Update Data (Changed {employee} to {id})
    Route::post('/employees/{id}/status', [\App\Http\Controllers\EmployeeController::class, 'updateStatus'])->name('employees.update-status');
    Route::delete('/employees/{id}/terminate', [\App\Http\Controllers\EmployeeController::class, 'terminate'])->name('employees.terminate');
    Route::get('/employees/{id}/payroll', [PayrollController::class, 'generatePaySlip'])->name('employees.payroll');
    Route::post('/employees/{id}/save-payroll', [\App\Http\Controllers\EmployeeController::class, 'savePayroll'])->name('employees.payroll.save');
    Route::post('/employees/{id}/send-mail', [\App\Http\Controllers\EmployeeController::class, 'sendMail'])->name('employees.send-mail');

    // Email Template Management Routes
    Route::get('/email-templates', [\App\Http\Controllers\EmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::put('/email-templates', [\App\Http\Controllers\EmailTemplateController::class, 'update'])->name('email-templates.update');


    // Department Management Routes
    Route::get('/departments', [\App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [\App\Http\Controllers\DepartmentController::class, 'store'])->name('departments.store');
    Route::put('/departments/{department}', [\App\Http\Controllers\DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [\App\Http\Controllers\DepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/positions', [\App\Http\Controllers\PositionController::class, 'index'])->name('positions.index');
    Route::post('/positions', [\App\Http\Controllers\PositionController::class, 'store'])->name('positions.store');
    Route::put('/positions/{position}', [\App\Http\Controllers\PositionController::class, 'update'])->name('positions.update');
    Route::post('/positions/referral-links', [\App\Http\Controllers\PositionController::class, 'storeReferralLink'])->name('positions.referral-links.store');
    Route::patch('/positions/referral-links/{referralLink}/toggle', [\App\Http\Controllers\PositionController::class, 'toggleReferralLink'])->name('positions.referral-links.toggle');
    Route::delete('/positions/referral-links/{referralLink}', [\App\Http\Controllers\PositionController::class, 'destroyReferralLink'])->name('positions.referral-links.destroy');
    
    Route::post('/questions', [\App\Http\Controllers\QuestionController::class, 'store'])->name('questions.store');
    Route::delete('/questions/{question}', [\App\Http\Controllers\QuestionController::class, 'destroy'])->name('questions.destroy');

    // Company Shifts Management
    Route::get('/shifts', [\App\Http\Controllers\ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts', [\App\Http\Controllers\ShiftController::class, 'store'])->name('shifts.store');
    Route::put('/shifts/{shift}', [\App\Http\Controllers\ShiftController::class, 'update'])->name('shifts.update');
    Route::patch('/shifts/{shift}/toggle', [\App\Http\Controllers\ShiftController::class, 'toggle'])->name('shifts.toggle');
    Route::delete('/shifts/{shift}', [\App\Http\Controllers\ShiftController::class, 'destroy'])->name('shifts.destroy');

    // Admin Attendance & Leave Approvals
    Route::post('/attendance/sync-tipsoi', [\App\Http\Controllers\AttendanceController::class, 'syncTipsoiAttendance'])->name('attendance.sync-tipsoi');
    Route::get('/company/attendance/today', [AttendanceController::class, 'companyTodayAttendance'])->name('company.attendance.today');
    Route::post('/attendance/{id}/approve-late', [AttendanceController::class, 'approveLate'])->name('attendance.approve-late');
    Route::patch('/leaves/{id}/status', [LeaveController::class, 'updateStatus'])->name('leaves.update-status');

    // Task Assignment, Review & Employee Performance Scores
    Route::get('/tasks', [\App\Http\Controllers\TaskController::class, 'adminIndex'])->name('tasks.index');
    Route::post('/tasks', [\App\Http\Controllers\TaskController::class, 'assign'])->name('tasks.store');
    Route::post('/tasks/{task}/review', [\App\Http\Controllers\TaskController::class, 'review'])->name('tasks.review');
    Route::delete('/tasks/{task}', [\App\Http\Controllers\TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::get('/performance', [\App\Http\Controllers\TaskController::class, 'performance'])->name('performance.index');

    // Monthly KPI Report (role-based rules, ranking, manager ratings)
    Route::prefix('kpi')->name('kpi.')->group(function () {
        Route::get('/', [\App\Http\Controllers\KpiController::class, 'index'])->name('index');
        Route::get('/settings', [\App\Http\Controllers\KpiController::class, 'settings'])->name('settings');
        Route::put('/settings', [\App\Http\Controllers\KpiController::class, 'updateSettings'])->name('settings.update');
        Route::get('/employees/{employee}', [\App\Http\Controllers\KpiController::class, 'show'])->name('show');
        Route::post('/employees/{employee}/template', [\App\Http\Controllers\KpiController::class, 'assignTemplate'])->name('assign');
        Route::post('/employees/{employee}/review', [\App\Http\Controllers\KpiController::class, 'saveReview'])->name('review');
    });

    // Biometric Attendance Devices, Mapping & Live Logs
    Route::prefix('biometric')->name('biometric.')->group(function () {
        Route::get('/', [BiometricController::class, 'index'])->name('index');
        Route::get('/live-feed', [BiometricController::class, 'liveFeed'])->name('live-feed');
        Route::post('/devices', [BiometricController::class, 'storeDevice'])->name('devices.store');
        Route::put('/devices/{device}', [BiometricController::class, 'updateDevice'])->name('devices.update');
        Route::delete('/devices/{device}', [BiometricController::class, 'destroyDevice'])->name('devices.destroy');
        Route::post('/devices/{device}/toggle', [BiometricController::class, 'toggleDevice'])->name('devices.toggle');
        Route::post('/employees/{employee}/map', [BiometricController::class, 'mapEmployee'])->name('employees.map');
        Route::post('/simulate-punch', [BiometricController::class, 'simulatePunch'])->name('simulate');
        Route::post('/logs/{log}/reprocess', [BiometricController::class, 'reprocessLog'])->name('logs.reprocess');
        Route::delete('/logs/{log}', [BiometricController::class, 'destroyLog'])->name('logs.destroy');
        Route::delete('/logs', [BiometricController::class, 'clearLogs'])->name('logs.clear');
        Route::post('/telegram/settings', [BiometricController::class, 'updateTelegramSettings'])->name('telegram.settings');
        Route::post('/telegram/detect-chats', [BiometricController::class, 'detectTelegramChats'])->name('telegram.detect-chats');
        Route::post('/telegram/test', [BiometricController::class, 'testTelegram'])->name('telegram.test');
    });
 
    // API Token Management Routes (ড্যাশবোর্ড থেকে টোকেন বানানো ও ডিলিট করার জন্য)
    Route::post('/api-tokens/generate', [\App\Http\Controllers\DashboardController::class, 'generateApiToken'])->name('api-tokens.generate');
    Route::delete('/api-tokens/{id}/revoke', [\App\Http\Controllers\DashboardController::class, 'revokeApiToken'])->name('api-tokens.revoke');

});


// ==========================================
// 3. Employee & Common Routes (For All Logged in users)
// ==========================================
Route::middleware(['auth'])->group(function () {
    
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    //Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
    Route::post('/attendance/{id}/update-reason', [AttendanceController::class, 'updateLateReason'])->name('attendance.update-reason');
    Route::post('/attendance/auto-sync-tipsoi', [AttendanceController::class, 'autoSyncTipsoi'])->name('attendance.auto-sync-tipsoi');
    Route::get('/my-attendance', [AttendanceController::class, 'myAttendance'])->name('my-attendance');

    // My Tasks, Work Updates & Monthly Score (own account only)
    Route::get('/my-tasks', [\App\Http\Controllers\TaskController::class, 'myTasks'])->name('my-tasks');
    Route::post('/my-tasks', [\App\Http\Controllers\TaskController::class, 'storeSelfTask'])->name('my-tasks.store');
    Route::post('/my-tasks/{task}/progress', [\App\Http\Controllers\TaskController::class, 'updateProgress'])->name('my-tasks.progress');
    Route::post('/my-tasks/{task}/submit', [\App\Http\Controllers\TaskController::class, 'submit'])->name('my-tasks.submit');
    Route::post('/my-work-updates', [\App\Http\Controllers\TaskController::class, 'storeDailyUpdate'])->name('work-updates.store');

    // My KPI (own data only) & daily KPI work report
    Route::get('/my-kpi', [\App\Http\Controllers\KpiController::class, 'myKpi'])->name('my-kpi');
    Route::post('/my-kpi/reports', [\App\Http\Controllers\KpiController::class, 'storeReport'])->name('my-kpi.reports.store');
    Route::delete('/my-kpi/reports/{report}', [\App\Http\Controllers\KpiController::class, 'destroyReport'])->name('my-kpi.reports.destroy');

    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index'); 
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
});


// ==========================================
// 4. Candidate Funnel Routes (Public)
// ==========================================
Route::get('/apply/iq', [CandidateFunnelController::class, 'showIQ'])->name('candidate.iq');
Route::post('/apply/iq/process', [CandidateFunnelController::class, 'processIQ'])->name('candidate.process_iq');

Route::get('/apply/departmental', [CandidateFunnelController::class, 'showDepartmental'])->name('candidate.departmental');
Route::post('/apply/departmental/process', [CandidateFunnelController::class, 'processDepartmental'])->name('candidate.process_departmental');

Route::get('/apply/documents', [CandidateFunnelController::class, 'showDocuments'])->name('candidate.documents');
Route::post('/apply/documents/process', [CandidateFunnelController::class, 'processDocuments'])->name('candidate.process_documents');

Route::get('/apply/rules', [CandidateFunnelController::class, 'showRules'])->name('candidate.rules');
Route::post('/apply/rules/process', [CandidateFunnelController::class, 'processRules'])->name('candidate.process_rules');

Route::get('/apply/success', [CandidateFunnelController::class, 'success'])->name('candidate.success');

Route::get('/apply/{company_name}/{ref?}', [CandidateFunnelController::class, 'showRegister'])->name('candidate.apply.show');
Route::post('/apply/{company_name}/{ref?}', [CandidateFunnelController::class, 'processRegister'])->name('candidate.apply.process');

Route::get('/apply-reset/{company_name}', function ($company_name) {
    session()->forget('candidate_id');
    return redirect()->route('candidate.apply.show', ['company_name' => $company_name]);
});

require __DIR__.'/auth.php';


//https://my-chat.app.n8n.cloud/workflow/ZLSAcw9ul1aYDLy6/e7259f 