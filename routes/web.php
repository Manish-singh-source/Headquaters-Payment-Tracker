<?php

use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\BulkUploadController;
use App\Http\Controllers\DailyTrackerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('area:dashboard')->name('dashboard');

    // Payments
    Route::get('/payments/export', [PaymentController::class, 'export'])->middleware('area:payments')->name('payments.export');
    Route::resource('payments', PaymentController::class)->middleware('area:payments')->except(['destroy']);
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->middleware('area:payments')->name('payments.destroy');
    Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve'])->middleware('area:payments')->name('payments.approve');
    Route::post('/payments/{payment}/dismiss', [PaymentController::class, 'dismiss'])->middleware('area:payments')->name('payments.dismiss');
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->middleware('area:payments')->name('payments.reject');
    Route::post('/payments/{payment}/mark-paid', [PaymentController::class, 'markPaid'])->middleware('area:payments')->name('payments.mark-paid');
    Route::get('/payments/{payment}/advice', [PaymentController::class, 'generateAdvice'])->middleware('area:payments')->name('payments.advice');
    Route::get('/payments/{payment}/advice/details', [PaymentController::class, 'adviceForm'])->middleware('area:payments')->name('payments.advice.form');
    Route::post('/payments/{payment}/advice', [PaymentController::class, 'storeAdvice'])->middleware('area:payments')->name('payments.advice.store');

    // Receipts
    Route::get('/receipts/export', [ReceiptController::class, 'export'])->middleware('area:receipts')->name('receipts.export');
    Route::get('/receipts', [ReceiptController::class, 'index'])->middleware('area:receipts')->name('receipts.index');
    Route::post('/receipts', [ReceiptController::class, 'store'])->middleware('area:receipts')->name('receipts.store');
    Route::get('/receipts/{receipt}/edit', [ReceiptController::class, 'edit'])->middleware('area:receipts')->name('receipts.edit');
    Route::put('/receipts/{receipt}', [ReceiptController::class, 'update'])->middleware('area:receipts')->name('receipts.update');
    Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->middleware('area:receipts')->name('receipts.show');
    Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->middleware('area:receipts')->name('receipts.destroy');

    // Daily Tracker
    Route::get('/daily-tracker/export', [DailyTrackerController::class, 'export'])->middleware('area:daily-tracker')->name('daily-tracker.export');
    Route::get('/daily-tracker', [DailyTrackerController::class, 'index'])->middleware('area:daily-tracker')->name('daily-tracker.index');

    // Bank Reconciliation
    Route::get('/bank-reconciliation', [BankReconciliationController::class, 'index'])->middleware('area:bank-reconciliation')->name('bank-reconciliation.index');
    Route::get('/bank-reconciliation/sample', [BankReconciliationController::class, 'downloadSample'])->middleware('area:bank-reconciliation')->name('bank-reconciliation.sample');
    Route::post('/bank-reconciliation/upload', [BankReconciliationController::class, 'upload'])->middleware('area:bank-reconciliation')->name('bank-reconciliation.upload');
    Route::get('/bank-reconciliation/{bankStatement}', [BankReconciliationController::class, 'show'])->middleware('area:bank-reconciliation')->name('bank-reconciliation.show');
    Route::post('/bank-reconciliation/adjustment', [BankReconciliationController::class, 'manualAdjustment'])->middleware('area:bank-reconciliation')->name('bank-reconciliation.adjustment');

    // Bulk Upload
    Route::get('/bulk/payments-sample', [BulkUploadController::class, 'paymentsSample'])->middleware('area:payments')->name('bulk.payments-sample');
    Route::post('/bulk/payments',       [BulkUploadController::class, 'uploadPayments'])->middleware('area:payments')->name('bulk.upload-payments');
    Route::get('/bulk/receipts-sample', [BulkUploadController::class, 'receiptsSample'])->middleware('area:receipts')->name('bulk.receipts-sample');
    Route::post('/bulk/receipts',       [BulkUploadController::class, 'uploadReceipts'])->middleware('area:receipts')->name('bulk.upload-receipts');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->middleware('area:reports')->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->middleware('area:reports')->name('reports.export');

    // Settings (admin/director only)
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('area:settings')->name('settings.index');
    Route::get('/settings/bank-accounts', fn() => redirect()->route('settings.index'))->middleware('area:settings')->name('settings.bank-accounts.index');
    Route::get('/settings/users', fn() => redirect()->route('settings.index'))->middleware('area:settings')->name('settings.users.index');
    Route::post('/settings/bank-accounts', [SettingsController::class, 'storeBankAccount'])->middleware('area:settings')->name('settings.bank-accounts.store');
    Route::put('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'updateBankAccount'])->middleware('area:settings')->name('settings.bank-accounts.update');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])->middleware('area:settings')->name('settings.users.store');
    Route::put('/settings/users/{user}', [SettingsController::class, 'updateUser'])->middleware('area:settings')->name('settings.users.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
