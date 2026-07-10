<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ElderlyController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Controllers\Api\HealthDataController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CaregiverController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| ElderCare API endpoints
| Base URL: /api
|
*/

// ==========================================
// PUBLIC ROUTES (No authentication required)
// ==========================================
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
});

// ==========================================
// PROTECTED ROUTES (Authentication required)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {

    // Auth / Profile
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
    });

    // Elderly Management
    Route::apiResource('elderly', ElderlyController::class);

    // Subscriptions
    Route::get('/subscriptions/packages', [SubscriptionController::class, 'packages']);
    Route::post('/subscriptions', [SubscriptionController::class, 'store']);
    Route::get('/subscriptions', [SubscriptionController::class, 'index']);
    Route::get('/subscriptions/{id}', [SubscriptionController::class, 'show']);

    // Activities
    Route::post('/activities', [ActivityController::class, 'store']);
    Route::get('/activities/elderly/{elderlyId}', [ActivityController::class, 'getByElderly']);

    // Visits
    Route::post('/visits', [VisitController::class, 'store']);
    Route::get('/visits', [VisitController::class, 'index']);
    Route::get('/visits/{id}', [VisitController::class, 'show']);
    Route::put('/visits/{id}', [VisitController::class, 'update']);

    // Health Data
    Route::post('/health-data', [HealthDataController::class, 'store']);
    Route::get('/health-data/elderly/{elderlyId}', [HealthDataController::class, 'getByElderly']);

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);

    // ==========================================
    // ADMIN ROUTES (Admin role required)
    // ==========================================
    Route::middleware('admin')->prefix('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminController::class, 'dashboard']);

        // User Management
        Route::get('/users', [AdminController::class, 'userIndex']);
        Route::post('/users', [AdminController::class, 'userStore']);
        Route::get('/users/{id}', [AdminController::class, 'userShow']);
        Route::put('/users/{id}', [AdminController::class, 'userUpdate']);
        Route::delete('/users/{id}', [AdminController::class, 'userDestroy']);

        // Caregiver Management
        Route::post('/caregivers', [AdminController::class, 'registerCaregiver']);
        Route::get('/caregivers', [AdminController::class, 'listCaregivers']);
        Route::put('/caregivers/{id}', [AdminController::class, 'updateCaregiver']);
        Route::delete('/caregivers/{id}', [AdminController::class, 'deleteCaregiver']);

        // Transaction Management
        Route::get('/transactions', [AdminController::class, 'transactionIndex']);
        Route::get('/transactions/{id}', [AdminController::class, 'transactionShow']);
        Route::put('/transactions/{id}', [AdminController::class, 'transactionUpdate']);

        // Package Management
        Route::get('/packages', [AdminController::class, 'packageIndex']);
        Route::post('/packages', [AdminController::class, 'packageStore']);
        Route::put('/packages/{id}', [AdminController::class, 'packageUpdate']);
        Route::delete('/packages/{id}', [AdminController::class, 'packageDestroy']);

        // Caregiver Task Management
        Route::get('/tasks', [AdminController::class, 'taskIndex']);
        Route::post('/tasks', [AdminController::class, 'taskStore']);
        Route::get('/tasks/{id}', [AdminController::class, 'taskShow']);
        Route::put('/tasks/{id}', [AdminController::class, 'taskUpdate']);
        Route::delete('/tasks/{id}', [AdminController::class, 'taskDestroy']);

        // Reports
        Route::get('/reports/revenue', [AdminController::class, 'reportRevenue']);
        Route::get('/reports/users', [AdminController::class, 'reportUsers']);
        Route::get('/reports/subscriptions', [AdminController::class, 'reportSubscriptions']);
    });

    // ==========================================
    // CAREGIVER ROUTES (Caregiver role required)
    // ==========================================
    Route::middleware('caregiver')->prefix('caregiver')->group(function () {
        Route::get('/dashboard', [CaregiverController::class, 'dashboard']);
        Route::get('/tasks', [CaregiverController::class, 'tasks']);
        Route::get('/tasks/{id}', [CaregiverController::class, 'taskShow']);
        Route::put('/tasks/{id}', [CaregiverController::class, 'taskUpdate']);
        Route::get('/assigned-elderly', [CaregiverController::class, 'assignedElderly']);
        Route::get('/elderly/{elderlyId}/tasks', [CaregiverController::class, 'elderlyTasks']);
    });
});
