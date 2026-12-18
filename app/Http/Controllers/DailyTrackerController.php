<?php

namespace App\Http\Controllers;

use App\Models\Adjustment;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DailyTrackerController extends Controller
{
    public function index(Request $request)
    {
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::today()->subDays(30);
        $toDate   = $request->to_date   ? Carbon::parse($request->to_date)   : Carbon::today();
        $search   = $request->search;

        $payments = Payment::with('requestedBy', 'bankAccount')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$fromDate->startOfDay(), $toDate->copy()->endOfDay()])
            ->when($search, fn($q) => $q->where('payee', 'like', "%$search%"))
            ->get()
            ->map(fn($p) => [
                'id'          => $p->id,
                'view_url'    => route('payments.show', $p),
                'date'        => $p->paid_at->toDateString(),
                'type'        => 'payment',
                'description' => $p->payee . ' (' . $p->payment_number . ')',
                'debit'       => $p->amount_to_release,
                'credit'      => 0,
                'reference'   => $p->utr_number,
                'bank'        => $p->bankAccount?->name,
            ]);

        $receipts = Receipt::with('bankAccount')
            ->whereBetween('receipt_date', [$fromDate, $toDate])
            ->when($search, fn($q) => $q->where('debtor', 'like', "%$search%"))
            ->get()
            ->map(fn($r) => [
                'id'          => $r->id,
                'view_url'    => route('receipts.show', $r),
                'date'        => $r->receipt_date->toDateString(),
                'type'        => 'receipt',
                'description' => $r->debtor . ' (' . $r->receipt_number . ')',
                'debit'       => 0,
                'credit'      => $r->amount,
                'reference'   => $r->reference_number,
                'bank'        => $r->bankAccount?->name,
            ]);

        $adjustments = Adjustment::with('bankAccount')
            ->whereBetween('adjustment_date', [$fromDate, $toDate])
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'view_url'    => null,
                'date'        => $a->adjustment_date->toDateString(),
                'type'        => 'adjustment',
                'description' => $a->description,
                'debit'       => $a->type === 'debit' ? $a->amount : 0,
                'credit'      => $a->type === 'credit' ? $a->amount : 0,
                'reference'   => null,
                'bank'        => $a->bankAccount?->name,
            ]);

        $entries = $payments->concat($receipts)->concat($adjustments)->sortBy('date')->values();

        // Calculate running balance
        $bankAccounts = BankAccount::where('is_active', true)->get();
        $openingBalance = $bankAccounts->sum('opening_balance');

        // Add receipts/payments before fromDate
        $preReceipts  = Receipt::where('receipt_date', '<', $fromDate)->sum('amount');
        $prePayments  = Payment::where('status', 'paid')->where('paid_at', '<', $fromDate->copy()->startOfDay())->sum('amount_to_release');
        $preAdjCredit = Adjustment::where('type', 'credit')->where('adjustment_date', '<', $fromDate)->sum('amount');
        $preAdjDebit  = Adjustment::where('type', 'debit')->where('adjustment_date', '<', $fromDate)->sum('amount');

        $runningBalance = $openingBalance + $preReceipts - $prePayments + $preAdjCredit - $preAdjDebit;

        $entriesWithBalance = collect();
        foreach ($entries as $entry) {
            $runningBalance += $entry['credit'] - $entry['debit'];
            $entriesWithBalance->push(array_merge($entry, ['balance' => $runningBalance]));
        }

        return view('daily-tracker.index', compact(
            'entriesWithBalance', 'fromDate', 'toDate', 'search',
            'openingBalance', 'bankAccounts'
        ));
    }
}
