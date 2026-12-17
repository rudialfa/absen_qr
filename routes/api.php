<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\EnsureEmployee;
use Illuminate\Support\Facades\Route;

// Alamat dasar: /api/v1  (dimuat dari AppServiceProvider)

// Alat ESP32-CAM
Route::prefix('device')->middleware(['throttle:device', AuthenticateDevice::class])->group(function () {
    Route::post('/scan', [DeviceController::class, 'scan']);
    Route::post('/scans', [DeviceController::class, 'batch']);
    Route::post('/heartbeat', [DeviceController::class, 'heartbeat']);
});

// Aplikasi karyawan (Flutter)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
Route::middleware(['auth:sanctum', EnsureEmployee::class, 'throttle:60,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/password', [AuthController::class, 'password'])->middleware('throttle:6,1,password');
    Route::get('/me', [EmployeeController::class, 'me']);
    Route::get('/card', [EmployeeController::class, 'card']);
    Route::get('/attendances', [EmployeeController::class, 'attendances']);
});
