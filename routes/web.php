<?php

use App\Http\Controllers\BankReconciliationController;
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
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Payments
    Route::resource('payments', PaymentController::class)->except(['edit', 'update']);
    Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
    Route::post('/payments/{payment}/mark-paid', [PaymentController::class, 'markPaid'])->name('payments.mark-paid');
    Route::get('/payments/{payment}/advice', [PaymentController::class, 'generateAdvice'])->name('payments.advice');

    // Receipts
    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');

    // Daily Tracker
    Route::get('/daily-tracker', [DailyTrackerController::class, 'index'])->name('daily-tracker.index');

    // Bank Reconciliation
    Route::get('/bank-reconciliation', [BankReconciliationController::class, 'index'])->name('bank-reconciliation.index');
    Route::get('/bank-reconciliation/sample', [BankReconciliationController::class, 'downloadSample'])->name('bank-reconciliation.sample');
    Route::post('/bank-reconciliation/upload', [BankReconciliationController::class, 'upload'])->name('bank-reconciliation.upload');
    Route::get('/bank-reconciliation/{bankStatement}', [BankReconciliationController::class, 'show'])->name('bank-reconciliation.show');
    Route::post('/bank-reconciliation/adjustment', [BankReconciliationController::class, 'manualAdjustment'])->name('bank-reconciliation.adjustment');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    // Settings (admin/director only)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/bank-accounts', fn() => redirect()->route('settings.index'))->name('settings.bank-accounts.index');
    Route::get('/settings/users', fn() => redirect()->route('settings.index'))->name('settings.users.index');
    Route::post('/settings/bank-accounts', [SettingsController::class, 'storeBankAccount'])->name('settings.bank-accounts.store');
    Route::put('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'updateBankAccount'])->name('settings.bank-accounts.update');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
    Route::put('/settings/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
