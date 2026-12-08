<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminBotApiController;

Route::middleware(['auth:sanctum', 'role:Company Admin|Super Admin'])->prefix('admin')->group(function () {

    // 0. SaaS Master Routes (Shob company list ebong Company Name diye Full Overview)
    Route::get('/companies', [AdminBotApiController::class, 'companies']);
    Route::get('/company-overview', [AdminBotApiController::class, 'companyOverview']);

    // 1. Attendance & Tipsoi Sync (Pass ?company=CompanyName for Super Admin)
    Route::get('/attendance/today', [AdminBotApiController::class, 'todayAttendance']);
    Route::post('/attendance/sync', [AdminBotApiController::class, 'syncTipsoi']);
    Route::post('/attendance/{id}/approve-late', [AdminBotApiController::class, 'approveLate']);

    // 2. Employees & Payroll (Pass ?company=CompanyName for Super Admin)
    Route::get('/employees', [AdminBotApiController::class, 'employees']);
    Route::get('/employees/{id}', [AdminBotApiController::class, 'employeeDetails']);
    Route::post('/employees/{id}/save-payroll', [AdminBotApiController::class, 'savePayroll']);

    // 3. Leave Approvals (Pass ?company=CompanyName for Super Admin)
    Route::get('/leaves', [AdminBotApiController::class, 'leaves']);
    Route::patch('/leaves/{id}/status', [AdminBotApiController::class, 'updateLeaveStatus']);

    // 4. Job Candidates / Applications (Pass ?company=CompanyName for Super Admin)
    Route::get('/applications', [AdminBotApiController::class, 'candidates']);
    Route::post('/applications/{candidate}/status', [AdminBotApiController::class, 'updateCandidateStatus']);
    Route::post('/applications/{candidate}/approve', [AdminBotApiController::class, 'approveCandidate']);

});
