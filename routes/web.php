<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\EnsureInstalled;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureInstalled::class)->group(function () {
    Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store')->middleware('throttle:10,1');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
        Route::get('/bills/new', [BillController::class, 'create'])->name('bills.create');
        Route::post('/bills', [BillController::class, 'store'])->name('bills.store');
        Route::get('/bills/{bill}', [BillController::class, 'show'])->name('bills.show')->whereNumber('bill');
        Route::post('/bills/{bill}/print', [BillController::class, 'print'])->name('bills.print')->whereNumber('bill');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
