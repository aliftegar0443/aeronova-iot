<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NewsEventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SensorController;
use App\Http\Controllers\SensorLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NewsEventController::class, 'welcome'])->name('welcome');
Route::get('/trial', [NewsEventController::class, 'trial'])->name('trial');
Route::get('/news/{newsEvent}', [NewsEventController::class, 'show'])->name('news.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(app()->environment(['local', 'testing']) ? 'throttle:60,1' : 'throttle:5,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(app()->environment(['local', 'testing']) ? 'throttle:60,1' : 'throttle:5,1')
        ->name('register.store');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'resetPassword'])
        ->middleware(app()->environment(['local', 'testing']) ? 'throttle:60,1' : 'throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ml/classification', [DashboardController::class, 'mlClassification'])->name('ml.classification');
    Route::get('/ml/forecast', [DashboardController::class, 'mlForecast'])->name('ml.forecast');
    Route::get('/ml/anomaly-schedule', [SensorController::class, 'mlAnomalySchedule'])->name('ml.anomaly-schedule');
    Route::get('/monitoring', [SensorLogController::class, 'index'])->name('monitoring');
    Route::get('/monitoring/sensor/export', [SensorLogController::class, 'export'])
        ->name('monitoring.sensor.export');
    Route::post('/monitoring/sensor', [SensorLogController::class, 'store'])->name('monitoring.sensors.store');
    Route::put('/monitoring/sensor/{sensorLog}', [SensorLogController::class, 'update'])->name('monitoring.sensors.update');
    Route::delete('/monitoring/sensor/{sensorLog}', [SensorLogController::class, 'destroy'])->name('monitoring.sensors.destroy');
    Route::get('/control', [SensorController::class, 'showControl'])->name('control');
    Route::get('/kendali', [SensorController::class, 'showControl']);
    Route::post('/control/auto-mode', [SensorController::class, 'toggleAutoMode'])
        ->name('control.auto-mode.toggle');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile/info', [ProfileController::class, 'updateInfo'])->name('profile.info.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware(app()->environment(['local', 'testing']) ? 'throttle:60,1' : 'throttle:5,1')
        ->name('profile.password.update');
    Route::post('/profile/device-api-key/regenerate', [ProfileController::class, 'regenerateDeviceApiKey'])
        ->middleware(app()->environment(['local', 'testing']) ? 'throttle:60,1' : 'throttle:5,1')
        ->name('profile.device-api-key.regenerate');

    Route::get('/ai-assistant', [AiController::class, 'index'])->name('ai-assistant');
    Route::post('/ai-assistant/chat', [AiController::class, 'chat'])->name('ai-assistant.chat');

    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
    Route::post('/schedule/add', [ScheduleController::class, 'store'])->name('schedule.add');
    Route::post('/schedule/{id}/toggle', [ScheduleController::class, 'toggle'])->name('schedule.toggle');
    Route::delete('/schedule/{id}', [ScheduleController::class, 'destroy'])->name('schedule.destroy');
    Route::post('/schedule/clear', [ScheduleController::class, 'clearAll'])->name('schedule.clear');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/news', [NewsEventController::class, 'index'])->name('news.index');
    Route::post('/news', [NewsEventController::class, 'store'])->name('news.store');
    Route::get('/news/{newsEvent}/edit', [NewsEventController::class, 'edit'])->name('news.edit');
    Route::put('/news/{newsEvent}', [NewsEventController::class, 'update'])->name('news.update');
    Route::delete('/news/{newsEvent}', [NewsEventController::class, 'destroy'])->name('news.destroy');

    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::put('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
});
