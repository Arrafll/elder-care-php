<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\DashboardController;

// Home redirect - send authenticated admins to dashboard, guests to login
Route::get('/', function () {
    if (Auth::check() && Auth::user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('admin.login');
});

// Alias the default "login" route name Laravel expects for the auth
// middleware, so redirects and helpers like route('login') work correctly.
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// Admin Auth
Route::get('/admin/login', [DashboardController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [DashboardController::class, 'login']);
Route::post('/admin/logout', [DashboardController::class, 'logout'])->name('admin.logout');


// Admin Protected Routes
Route::middleware('auth')->prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Users
    Route::get('/users', [DashboardController::class, 'users'])->name('admin.users');
    Route::get('/users/create', [DashboardController::class, 'userCreate'])->name('admin.users.create');
    Route::post('/users', [DashboardController::class, 'userStore'])->name('admin.users.store');
    Route::get('/users/{id}/edit', [DashboardController::class, 'userEdit'])->name('admin.users.edit');
    Route::put('/users/{id}', [DashboardController::class, 'userUpdate'])->name('admin.users.update');
    Route::delete('/users/{id}', [DashboardController::class, 'userDestroy'])->name('admin.users.destroy');

    // Transactions
    Route::get('/transactions', [DashboardController::class, 'transactions'])->name('admin.transactions');
    Route::get('/transactions/{id}', [DashboardController::class, 'transactionShow'])->name('admin.transactions.show');
    Route::put('/transactions/{id}', [DashboardController::class, 'transactionUpdate'])->name('admin.transactions.update');

    // Packages
    Route::get('/packages', [DashboardController::class, 'packages'])->name('admin.packages');
    Route::get('/packages/create', [DashboardController::class, 'packageCreate'])->name('admin.packages.create');
    Route::post('/packages', [DashboardController::class, 'packageStore'])->name('admin.packages.store');
    Route::get('/packages/{id}/edit', [DashboardController::class, 'packageEdit'])->name('admin.packages.edit');
    Route::put('/packages/{id}', [DashboardController::class, 'packageUpdate'])->name('admin.packages.update');
    Route::delete('/packages/{id}', [DashboardController::class, 'packageDestroy'])->name('admin.packages.destroy');

    // Caregiver Tasks
    Route::get('/tasks', [DashboardController::class, 'tasks'])->name('admin.tasks');
    Route::get('/tasks/create', [DashboardController::class, 'taskCreate'])->name('admin.tasks.create');
    Route::post('/tasks', [DashboardController::class, 'taskStore'])->name('admin.tasks.store');
    Route::get('/tasks/{id}', [DashboardController::class, 'taskShow'])->name('admin.tasks.show');
    Route::get('/tasks/{id}/edit', [DashboardController::class, 'taskEdit'])->name('admin.tasks.edit');
    Route::put('/tasks/{id}', [DashboardController::class, 'taskUpdate'])->name('admin.tasks.update');
    Route::delete('/tasks/{id}', [DashboardController::class, 'taskDestroy'])->name('admin.tasks.destroy');

    // Reports
    Route::get('/reports', [DashboardController::class, 'reports'])->name('admin.reports');
});
