<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\OfficeSettingsController;
use App\Http\Controllers\Auth\LoginController;

// Auth
Route::get('/login',  [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout',[LoginController::class, 'logout'])->name('logout');
Route::get('/', fn() => redirect()->route('login'));

// Employee
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard',     [AttendanceController::class, 'dashboard'])->name('dashboard');
    Route::get('/my-attendance', [AttendanceController::class, 'history'])->name('attendance.history');
    Route::post('/check-in',     [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/check-out',    [AttendanceController::class, 'checkOut'])->name('attendance.checkout');
});

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', [AdminAttendanceController::class, 'dashboard'])->name('dashboard');

    // Attendance
    Route::get('/attendance',                      [AdminAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/pending',              [AdminAttendanceController::class, 'pendingReasons'])->name('attendance.pending');
    Route::post('/attendance/manual',              [AdminAttendanceController::class, 'manualMark'])->name('attendance.manual');
    Route::post('/attendance/{attendance}/review', [AdminAttendanceController::class, 'reviewReason'])->name('attendance.review');

    // Teams
    Route::get('/teams',               [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/create',        [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams',              [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}/edit',   [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}',        [TeamController::class, 'update'])->name('teams.update');
    Route::delete('/teams/{team}',     [TeamController::class, 'destroy'])->name('teams.destroy');
    Route::post('/teams/{id}/restore', [TeamController::class, 'restore'])->name('teams.restore');
    Route::delete('/teams/{id}/force', [TeamController::class, 'forceDelete'])->name('teams.force-delete');
    Route::post('/teams/{team}/toggle',[TeamController::class, 'toggle'])->name('teams.toggle');

    // Users / Employees
    Route::get('/users',                [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create',         [UserController::class, 'create'])->name('users.create');
    Route::post('/users',               [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit',    [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}',         [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}',      [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

    // Holidays
    Route::get('/holidays',                   [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('/holidays',                  [HolidayController::class, 'store'])->name('holidays.store');
    Route::put('/holidays/{holiday}',         [HolidayController::class, 'update'])->name('holidays.update');
    Route::delete('/holidays/{holiday}',      [HolidayController::class, 'destroy'])->name('holidays.destroy');
    Route::post('/holidays/{holiday}/toggle', [HolidayController::class, 'toggle'])->name('holidays.toggle');

    // ── Office Settings (NEW) ────────────────────────────────────────────
    Route::get('/settings', [OfficeSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [OfficeSettingsController::class, 'update'])->name('settings.update');
});
