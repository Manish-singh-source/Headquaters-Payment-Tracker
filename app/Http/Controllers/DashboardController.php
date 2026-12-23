<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Receipt;
use App\Services\BalanceService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $today    = Carbon::today();
        $viewDate = $request->day ? Carbon::parse($request->day)->startOfDay() : $today->copy();
        if ($viewDate->greaterThan($today)) {
            $viewDate = $today->copy();
        }

        $restricted = ! auth()->user()->canViewBalances();
        if ($restricted) {
            return $this->workDashboard($viewDate);
        }

        $balances     = new BalanceService();
        $bankAccounts = $balances->banks();

        $totalBalance = $balances->closing($today);

        $pendingPayments = Payment::where('status', 'pending')
            ->with('requestedBy')
            ->orderBy('payment_date')
            ->get();

        // Rejected in the last 30 days and not yet corrected. Approvers see all, others see their own requests.
        $rejectedPayments = Payment::where('status', 'rejected')
            ->whereNull('dismissed_at')
            ->where('rejected_at', '>=', now()->subDays(30))
            ->when(! auth()->user()->isApprover(), fn($q) => $q->where('requested_by', auth()->id()))
            ->with('requestedBy', 'rejectedBy')
            ->orderByDesc('rejected_at')
            ->get();

        $approvedNotPaid = Payment::where('status', 'approved')
            ->with('requestedBy', 'approvedBy')
            ->orderBy('approved_at')
            ->get();

        // Selected day: opening, received, paid, adjustments, closing (all banks)
        $day                  = $balances->period($viewDate, $viewDate);
        $todayReceipts        = $day['received'];
        $todayPayments        = $day['paid'];
        $todayAdjustments     = $day['adjustments'];
        $todayOpeningBalance  = $day['opening'];
        $todayClosing         = $day['closing'];
        $afterApprovedBalance = $totalBalance - $approvedNotPaid->sum('amount_to_release');
        $isToday              = $viewDate->isToday();

        // Bank-wise opening / closing for the selected day
        $bankRows = $bankAccounts->map(function ($bank) use ($balances, $viewDate) {
            $d = $balances->period($viewDate, $viewDate, $bank->id);
            return [
                'name'     => $bank->name,
                'opening'  => $d['opening'],
                'received' => $d['received'],
                'paid'     => $d['paid'],
                'closing'  => $d['closing'],
            ];
        });

        // 60-day closing balance chart
        $chartRows    = $balances->series($today->copy()->subDays(59), $today);
        $balanceChart = collect($chartRows)->map(fn($r) => [
            'date'    => Carbon::parse($r['date'])->format('d M'),
            'balance' => $r['closing'],
        ])->values();

        // Last 14 days: opening / received / paid / adjustments / closing
        $entryCounts = $this->entryCounts($today->copy()->subDays(13), $today);
        $last14Days  = collect($balances->series($today->copy()->subDays(13), $today))
            ->map(fn($r) => [
                'date'        => Carbon::parse($r['date'])->format('d M y'),
                'opening'     => $r['opening'],
                'received'    => $r['received'],
                'paid'        => $r['paid'],
                'adjustments' => $r['adjustments'],
                'closing'     => $r['closing'],
                'entries'     => $entryCounts[$r['date']] ?? 0,
            ])->values();

        // This month
        $monthPayments = Payment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->where('status', 'paid')->sum('amount_to_release');

        $monthReceipts = Receipt::whereMonth('receipt_date', now()->month)
            ->whereYear('receipt_date', now()->year)->sum('amount');

        return view('dashboard', compact(
            'bankAccounts', 'totalBalance', 'pendingPayments', 'approvedNotPaid', 'rejectedPayments',
            'todayPayments', 'todayReceipts', 'todayAdjustments', 'todayOpeningBalance', 'todayClosing',
            'afterApprovedBalance', 'last14Days', 'balanceChart', 'bankRows',
            'monthPayments', 'monthReceipts', 'viewDate', 'isToday'
        ) + ['restricted' => false]);
    }

    /** Dashboard for accounts staff: their work (approvals, payments to make, rejections). No balances. */
    private function workDashboard(Carbon $viewDate)
    {
        $pendingPayments = Payment::where('status', 'pending')->with('requestedBy')->orderBy('payment_date')->get();
        $approvedNotPaid = Payment::where('status', 'approved')->with('requestedBy', 'approvedBy')->orderBy('approved_at')->get();
        $rejectedPayments = Payment::where('status', 'rejected')
            ->whereNull('dismissed_at')
            ->where('rejected_at', '>=', now()->subDays(30))
            ->where('requested_by', auth()->id())
            ->with('requestedBy', 'rejectedBy')
            ->orderByDesc('rejected_at')
            ->get();

        $todayReceipts = Receipt::whereDate('receipt_date', $viewDate)->sum('amount');
        $todayPayments = Payment::where('status', 'paid')->whereDate('paid_at', $viewDate)->sum('amount_to_release');

        $monthPayments = Payment::whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)
            ->where('status', 'paid')->sum('amount_to_release');
        $monthReceipts = Receipt::whereMonth('receipt_date', now()->month)->whereYear('receipt_date', now()->year)->sum('amount');

        $isToday = $viewDate->isToday();

        return view('dashboard', compact(
            'pendingPayments', 'approvedNotPaid', 'rejectedPayments',
            'todayReceipts', 'todayPayments', 'monthPayments', 'monthReceipts', 'viewDate', 'isToday'
        ) + ['restricted' => true]);
    }

    /** Number of paid payments + receipts per day. */
    private function entryCounts(Carbon $from, Carbon $to): array
    {
        $counts = [];
        Payment::where('status', 'paid')->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('DATE(paid_at) as d, COUNT(*) as c')->groupBy('d')->get()
            ->each(function ($r) use (&$counts) { $counts[$r->d] = ($counts[$r->d] ?? 0) + $r->c; });
        Receipt::whereBetween('receipt_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('DATE(receipt_date) as d, COUNT(*) as c')->groupBy('d')->get()
            ->each(function ($r) use (&$counts) { $counts[$r->d] = ($counts[$r->d] ?? 0) + $r->c; });
        return $counts;
    }
}
