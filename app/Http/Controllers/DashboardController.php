<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $viewDate = $request->day ? Carbon::parse($request->day) : Carbon::today();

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

        $todayPayments = Payment::whereDate('paid_at', $viewDate)
            ->where('status', 'paid')
            ->sum('amount_to_release');

        $todayReceipts = Receipt::whereDate('receipt_date', $viewDate)
            ->sum('amount');

        $afterApprovedBalance = $totalBalance - $approvedNotPaid->sum('amount_to_release');
        $todayOpeningBalance  = $totalBalance - $todayReceipts + $todayPayments;
        $isToday              = $viewDate->isToday();

        // 60-day running balance chart
        $balanceChart = collect();
        $runningBalance = $bankAccounts->sum('opening_balance');
        for ($i = 59; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $runningBalance += Receipt::whereDate('receipt_date', $date)->sum('amount')
                             - Payment::whereDate('paid_at', $date)->where('status', 'paid')->sum('amount_to_release');
            $balanceChart->push(['date' => $date->format('d M'), 'balance' => $runningBalance]);
        }

        // Last 14 days with opening/closing
        $last14Days = collect();
        $slice = $balanceChart->slice(-14)->values();
        for ($i = 0; $i < 14; $i++) {
            $date     = Carbon::today()->subDays(13 - $i);
            $received = Receipt::whereDate('receipt_date', $date)->sum('amount');
            $paid     = Payment::whereDate('paid_at', $date)->where('status', 'paid')->sum('amount_to_release');
            $closing  = $slice[$i]['balance'] ?? 0;
            $opening  = $i > 0 ? ($slice[$i - 1]['balance'] ?? 0) : ($closing - $received + $paid);
            $entries  = Payment::whereDate('paid_at', $date)->where('status', 'paid')->count()
                      + Receipt::whereDate('receipt_date', $date)->count();
            $last14Days->push([
                'date'     => $date->format('d M y'),
                'opening'  => $opening,
                'received' => $received,
                'paid'     => $paid,
                'closing'  => $closing,
                'entries'  => $entries,
            ]);
        }

        // This month
        $monthPayments = Payment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->where('status', 'paid')->sum('amount_to_release');

        $monthReceipts = Receipt::whereMonth('receipt_date', now()->month)
            ->whereYear('receipt_date', now()->year)->sum('amount');

        return view('dashboard', compact(
            'bankAccounts', 'totalBalance', 'pendingPayments', 'approvedNotPaid',
            'todayPayments', 'todayReceipts', 'todayOpeningBalance', 'afterApprovedBalance',
            'last14Days', 'balanceChart', 'monthPayments', 'monthReceipts',
            'viewDate', 'isToday'
        ));
    }
}
