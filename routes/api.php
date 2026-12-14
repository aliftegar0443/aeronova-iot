<?php

use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SensorController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json([
    'status' => 'ok',
    'message' => 'AeroNova API siap menerima data ESP32',
    'time' => now(),
]))->name('api.ping');

Route::middleware(['throttle:600,1', 'device.api'])->group(function () {
    Route::get('/schedule', [ScheduleController::class, 'apiSchedule'])->name('schedule.api');
    Route::post('/sensor-data', [SensorController::class, 'store'])->name('sensor-data.store');
    Route::post('/data-udara', [SensorController::class, 'store'])->name('data-udara.store');
    Route::post('/sensors', [SensorController::class, 'store'])->name('sensors.store');
    Route::post('/sensor', [SensorController::class, 'store'])->name('sensor.store');
    Route::get('/sensors/latest', [SensorController::class, 'getLatest'])->name('sensors.latest');
    Route::get('/sensor/latest', [SensorController::class, 'getLatest'])->name('sensor.latest');
    Route::post('/relay', [SensorController::class, 'toggleRelay'])->name('relay.toggle');
    Route::post('/relay/toggle', [SensorController::class, 'toggleRelay'])->name('relay.toggle.compat');
    Route::get('/relay/command', [SensorController::class, 'getCommand'])->name('relay.command');
    Route::get('/auto-mode', [SensorController::class, 'getAutoMode'])->name('auto-mode.status');
});
