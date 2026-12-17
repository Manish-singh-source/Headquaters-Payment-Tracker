<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $bankAccounts = BankAccount::where('is_active', true)->get();

        $totalBalance = $bankAccounts->sum(fn($b) => $b->current_balance);

        $pendingPayments = Payment::where('status', 'pending')
            ->with('requestedBy')
            ->orderBy('payment_date')
            ->get();

        $approvedNotPaid = Payment::where('status', 'approved')
            ->with('requestedBy', 'approvedBy')
            ->orderBy('approved_at')
            ->get();

        $todayPayments = Payment::whereDate('paid_at', today())
            ->where('status', 'paid')
            ->sum('amount_to_release');

        $todayReceipts = Receipt::whereDate('receipt_date', today())
            ->sum('amount');

        // Last 14 days movement
        $last14Days = collect();
        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $last14Days->push([
                'date' => $date->format('d M'),
                'payments' => Payment::whereDate('paid_at', $date)->where('status', 'paid')->sum('amount_to_release'),
                'receipts' => Receipt::whereDate('receipt_date', $date)->sum('amount'),
            ]);
        }

        // 60-day balance chart
        $balanceChart = collect();
        $runningBalance = $bankAccounts->sum('opening_balance');
        for ($i = 59; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayReceipts = Receipt::whereDate('receipt_date', $date)->sum('amount');
            $dayPayments = Payment::whereDate('paid_at', $date)->where('status', 'paid')->sum('amount_to_release');
            $runningBalance += $dayReceipts - $dayPayments;
            $balanceChart->push(['date' => $date->format('d M'), 'balance' => $runningBalance]);
        }

        // This month summary
        $monthPayments = Payment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->where('status', 'paid')
            ->sum('amount_to_release');

        $monthReceipts = Receipt::whereMonth('receipt_date', now()->month)
            ->whereYear('receipt_date', now()->year)
            ->sum('amount');

        return view('dashboard', compact(
            'bankAccounts', 'totalBalance', 'pendingPayments', 'approvedNotPaid',
            'todayPayments', 'todayReceipts', 'last14Days', 'balanceChart',
            'monthPayments', 'monthReceipts'
        ));
    }
}
