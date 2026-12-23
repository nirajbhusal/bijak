<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillCancellationController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\ChallanController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebitNoteController;
use App\Http\Controllers\DigitalPaymentReportController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SalesBookController;
use App\Http\Controllers\SalesRegisterController;
use App\Http\Controllers\SealController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TdsCertificateController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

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
        Route::get('/bills/{bill}/ubl', [BillController::class, 'ubl'])->name('bills.ubl')->whereNumber('bill');
        Route::post('/bills/{bill}/print', [BillController::class, 'print'])->name('bills.print')->whereNumber('bill');
        Route::get('/bills/{bill}/credit-note', [CreditNoteController::class, 'create'])->name('credit-notes.create')->whereNumber('bill');
        Route::post('/bills/{bill}/credit-note', [CreditNoteController::class, 'store'])->name('credit-notes.store')->whereNumber('bill');
        Route::get('/reports/sales-register', SalesRegisterController::class)->name('reports.sales-register');
        Route::get('/reports/sales-book', SalesBookController::class)->name('reports.sales-book');
        Route::get('/reports/cancelled-bills', [BillCancellationController::class, 'index'])->name('reports.cancelled-bills');
        Route::view('/help', 'help')->name('help');
        Route::view('/help/ne', 'help-ne')->name('help.ne');
        Route::get('/bills/{bill}/debit-note', [DebitNoteController::class, 'create'])->name('debit-notes.create')->whereNumber('bill');
        Route::post('/bills/{bill}/debit-note', [DebitNoteController::class, 'store'])->name('debit-notes.store')->whereNumber('bill');
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/new', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/reports/purchase-book', [PurchaseController::class, 'book'])->name('reports.purchase-book');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/new', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show')->whereNumber('payment');
        Route::get('/tds', [TdsCertificateController::class, 'index'])->name('tds.index');
        Route::get('/tds/new', [TdsCertificateController::class, 'create'])->name('tds.create');
        Route::post('/tds', [TdsCertificateController::class, 'store'])->name('tds.store');
        Route::get('/tds/{certificate}', [TdsCertificateController::class, 'show'])->name('tds.show')->whereNumber('certificate');
        Route::get('/challans', [ChallanController::class, 'index'])->name('challans.index');
        Route::get('/challans/new', [ChallanController::class, 'create'])->name('challans.create');
        Route::post('/challans', [ChallanController::class, 'store'])->name('challans.store');
        Route::get('/challans/{challan}', [ChallanController::class, 'show'])->name('challans.show')->whereNumber('challan');
        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update')->whereNumber('item');
        Route::post('/items/{item}/stock', [ItemController::class, 'stock'])->name('items.stock')->whereNumber('item');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update')->whereNumber('customer');
        Route::get('/reports/digital-payments', DigitalPaymentReportController::class)->name('reports.digital-payments');

        Route::middleware(EnsureOwner::class)->group(function () {
            Route::get('/reports/activity', ActivityLogController::class)->name('reports.activity');
            Route::get('/reports/seals', SealController::class)->name('reports.seals');
            Route::get('/bills/{bill}/cancel', [BillCancellationController::class, 'create'])->name('bills.cancel.create')->whereNumber('bill');
            Route::post('/bills/{bill}/cancel', [BillCancellationController::class, 'store'])->name('bills.cancel.store')->whereNumber('bill');
            Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
            Route::post('/backups', [BackupController::class, 'store'])->name('backups.store')->middleware('throttle:6,1');
            Route::get('/backups/{name}', [BackupController::class, 'download'])->name('backups.download');
            Route::post('/purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void')->whereNumber('purchase');
            Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void')->whereNumber('payment');
            Route::post('/tds/{certificate}/void', [TdsCertificateController::class, 'void'])->name('tds.void')->whereNumber('certificate');
            Route::post('/challans/{challan}/void', [ChallanController::class, 'void'])->name('challans.void')->whereNumber('challan');
            Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy')->whereNumber('item');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy')->whereNumber('customer');
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->whereNumber('user');
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        });
        Route::post('/language', function (Request $request) {
            $request->session()->put('locale', $request->validate(['locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))]])['locale']);

            return back();
        })->name('language');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
