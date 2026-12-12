<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminBotApiController;
use App\Http\Controllers\Api\BiometricWebhookController;
use App\Http\Controllers\Api\WebApplicationEmployeeApiController;

// ==========================================
// Biometric WebSocket Bridge / Push API
// ==========================================
Route::prefix('biometric')->group(function () {
    Route::post('/register', [BiometricWebhookController::class, 'register']);
    Route::post('/offline', [BiometricWebhookController::class, 'offline']);
    Route::post('/punch', [BiometricWebhookController::class, 'punch']);
});

// Secret-protected HTTP Cron endpoint for 24/7 Tipsoi Cloud Auto-Sync
Route::match(['get', 'post'], '/cron/tipsoi-sync', [BiometricWebhookController::class, 'cronTipsoiSync']);

// ==========================================
// External Web Application Scoped Employee API (API Key Auth)
// Returns ONLY /employees of companies ticked for the authenticated Web App
// ==========================================
Route::prefix('web-app')->group(function () {
    Route::get('/companies', [WebApplicationEmployeeApiController::class, 'companies']);
    Route::get('/employees', [WebApplicationEmployeeApiController::class, 'employees']);
    Route::get('/employees/{id}', [WebApplicationEmployeeApiController::class, 'showEmployee']);
});

// ==========================================
// Admin & Super Admin API (Bot Automation)
// ==========================================
Route::middleware(['auth:sanctum', 'role:Super Admin|Company Admin'])->prefix('admin')->group(function () {

    // 0. Super Admin Only: Company Management
    Route::get('/companies', [AdminBotApiController::class, 'companies']);
    Route::post('/companies/create', [AdminBotApiController::class, 'createCompany']); 
    Route::post('/companies/{id}/update', [AdminBotApiController::class, 'updateCompany']); // POST for multipart data
    Route::delete('/companies/{id}/delete', [AdminBotApiController::class, 'deleteCompany']); 
    
    // 1. Dashboard Overview
    Route::get('/company-overview', [AdminBotApiController::class, 'companyOverview']);

    // 2. Attendance & Tipsoi Sync
    Route::get('/attendance/today', [AdminBotApiController::class, 'todayAttendance']);
    Route::post('/attendance/sync', [AdminBotApiController::class, 'syncTipsoi']);
    Route::post('/attendance/{id}/approve-late', [AdminBotApiController::class, 'approveLate']);

    // 3. Employees & Payroll Management
    Route::get('/employees', [AdminBotApiController::class, 'employees']);
    Route::get('/employees/{id}', [AdminBotApiController::class, 'employeeDetails']);
    Route::post('/employees/create', [AdminBotApiController::class, 'createEmployee']); // File uploads inside
    Route::post('/employees/{id}/update', [AdminBotApiController::class, 'updateEmployee']); // POST for file uploads
    Route::post('/employees/{id}/upload-iq-pdf', [AdminBotApiController::class, 'uploadIqPdf']); // NEW ROUTE
    Route::delete('/employees/{id}/terminate', [AdminBotApiController::class, 'terminateEmployee']); 
    Route::post('/employees/{id}/save-payroll', [AdminBotApiController::class, 'savePayroll']);

    // 4. Leave Approvals
    Route::get('/leaves', [AdminBotApiController::class, 'leaves']);
    Route::patch('/leaves/{id}/status', [AdminBotApiController::class, 'updateLeaveStatus']);

    // 5. Job Candidates / Applications Funnel
    Route::get('/applications', [AdminBotApiController::class, 'candidates']);
    Route::get('/applications/{id}/details', [AdminBotApiController::class, 'candidateDetails']); 
    Route::post('/applications/{id}/status', [AdminBotApiController::class, 'updateCandidateStatus']);
    Route::post('/applications/{id}/approve', [AdminBotApiController::class, 'approveCandidate']);

    // 6. Departments 
    Route::get('/departments', [AdminBotApiController::class, 'getDepartments']);
    Route::post('/departments/create', [AdminBotApiController::class, 'createDepartment']);
    Route::post('/departments/{id}/update', [AdminBotApiController::class, 'updateDepartment']); // Changed to POST
    Route::delete('/departments/{id}/delete', [AdminBotApiController::class, 'deleteDepartment']); 
    
    // 7. Positions 
    Route::get('/positions', [AdminBotApiController::class, 'getPositions']);
    Route::post('/positions/create', [AdminBotApiController::class, 'createPosition']);
    Route::post('/positions/{id}/update', [AdminBotApiController::class, 'updatePosition']); // Changed to POST
    Route::delete('/positions/{id}/delete', [AdminBotApiController::class, 'deletePosition']); 

    // 8. Questions 
    Route::get('/questions', [AdminBotApiController::class, 'getQuestions']);
    Route::post('/questions/create', [AdminBotApiController::class, 'createQuestion']);
    Route::delete('/questions/{id}/delete', [AdminBotApiController::class, 'deleteQuestion']); 
});