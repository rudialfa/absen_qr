<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\ShiftController;
use App\Http\Middleware\EnsureCompany;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/akun', 'account')->name('account');
    Route::put('/akun', [AccountController::class, 'update'])->middleware('throttle:6,1')->name('account.update');
});

// HR (perusahaannya sendiri) dan superadmin (perusahaan yang dipilih)
Route::middleware(['auth', 'can:manage-company', EnsureCompany::class])->group(function () {
    Route::controller(EmployeeController::class)->prefix('karyawan')->name('employees.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{employee}', 'edit')->whereNumber('employee')->name('edit');
        Route::put('/{employee}', 'update')->whereNumber('employee')->name('update');
        Route::post('/{employee}/status', 'toggle')->whereNumber('employee')->name('toggle');
    });
    Route::controller(ShiftController::class)->prefix('shift')->name('shifts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{shift}', 'edit')->whereNumber('shift')->name('edit');
        Route::put('/{shift}', 'update')->whereNumber('shift')->name('update');
        Route::delete('/{shift}', 'destroy')->whereNumber('shift')->name('destroy');
    });
    Route::controller(DeviceController::class)->prefix('alat')->name('devices.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{device}', 'update')->whereNumber('device')->name('update');
        Route::post('/{device}/status', 'toggle')->whereNumber('device')->name('toggle');
        Route::post('/{device}/token', 'token')->whereNumber('device')->name('token');
    });
    Route::get('/absensi', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/absensi/unduh', [AttendanceController::class, 'export'])->name('attendance.export');
    Route::get('/riwayat-scan', [AttendanceController::class, 'scans'])->name('attendance.scans');
    Route::get('/profil-perusahaan', [CompanyController::class, 'profile'])->name('profile');
    Route::put('/profil-perusahaan', [CompanyController::class, 'updateProfile'])->name('profile.update');
    // Sementara sampai payment disambungkan. Alamatnya diatur di config/namecard.php (purchase_url).
    Route::get('/paket/{package}/beli', fn (string $package) => view('package', ['pack' => config("namecard.packages.$package")]))
        ->whereIn('package', ['premium', 'full'])->name('package.buy');
});

// Khusus superadmin
Route::middleware(['auth', 'can:superadmin'])->group(function () {
    Route::controller(CompanyController::class)->prefix('perusahaan')->name('companies.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{company}', 'edit')->whereNumber('company')->name('edit');
        Route::put('/{company}', 'update')->whereNumber('company')->name('update');
        Route::post('/{company}/status', 'toggle')->whereNumber('company')->name('toggle');
        Route::post('/{company}/pilih', 'select')->whereNumber('company')->name('select');
    });
    Route::controller(HrController::class)->prefix('akun-hr')->name('hr.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}', 'edit')->whereNumber('user')->name('edit');
        Route::put('/{user}', 'update')->whereNumber('user')->name('update');
        Route::post('/{user}/status', 'toggle')->whereNumber('user')->name('toggle');
    });
});

// Halaman name card: app/Modules/NameCard/routes/
