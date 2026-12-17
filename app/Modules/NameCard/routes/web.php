<?php

use App\Modules\NameCard\Http\Controllers\NameCardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NameCardController::class, 'index'])->name('index');
Route::get('/company', [NameCardController::class, 'companies'])->name('companies');
Route::post('/company', [NameCardController::class, 'selectCompany'])->name('company');
Route::post('/designs', [NameCardController::class, 'store'])->name('store');
Route::get('/designs/{design}/edit', [NameCardController::class, 'edit'])->whereNumber('design')->name('edit');
Route::put('/designs/{design}', [NameCardController::class, 'update'])->whereNumber('design')->name('update');
Route::post('/designs/{design}/app', [NameCardController::class, 'useInApp'])->whereNumber('design')->name('app');
Route::delete('/designs/{design}', [NameCardController::class, 'destroy'])->whereNumber('design')->name('destroy');
Route::get('/designs/{design}/print', [NameCardController::class, 'print'])->whereNumber('design')->name('print');
Route::post('/uploads', [NameCardController::class, 'upload'])->middleware('throttle:30,1')->name('upload');
Route::post('/employees/{employee}/replace-qr', [NameCardController::class, 'replaceQr'])->whereNumber('employee')->name('replace-qr');
