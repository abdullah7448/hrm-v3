<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BiometricWebhookController;

// ==========================================
// Biometric device ingest (WebSocket bridge -> HRM)
// Protected by the shared biometric secret (see BiometricWebhookController::verifySecret)
// ==========================================
Route::prefix('biometric')->group(function () {
    Route::post('/register', [BiometricWebhookController::class, 'register']);
    Route::post('/offline', [BiometricWebhookController::class, 'offline']);
    Route::post('/punch', [BiometricWebhookController::class, 'punch']);
});

// Secret-protected HTTP cron endpoint for Tipsoi Cloud auto-sync
Route::match(['get', 'post'], '/cron/tipsoi-sync', [BiometricWebhookController::class, 'cronTipsoiSync'])->middleware('throttle:10,1');
