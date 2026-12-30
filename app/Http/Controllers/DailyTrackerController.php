<?php

namespace App\Http\Controllers;

use App\Exports\ListExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Adjustment;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\BalanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DailyTrackerController extends Controller
{
    public function index(Request $request)
    {
        return view('daily-tracker.index', $this->data($request));
    }

    /** Excel download of the tracker for the selected dates. */
    public function export(Request $request)
    {
        $d = $this->data($request);
        $from = $d['fromDate']->format('d-m-Y');
        $to = $d['toDate']->format('d-m-Y');

        $rows = $d['entriesWithBalance']->map(fn($e) => [
            Carbon::parse($e['date'])->format('d-m-Y'), ucfirst($e['type']), $e['description'], $e['bank'],
            $e['reference'], (float) $e['debit'], (float) $e['credit'], round((float) $e['balance'], 2),
        ])->all();
        array_unshift($rows, [$from, null, 'Opening Balance', null, null, null, null, (float) $d['openingBalance']]);
        $rows[] = [$to, null, 'Closing Balance', null, null,
            (float) $d['entriesWithBalance']->sum('debit'), (float) $d['entriesWithBalance']->sum('credit'), (float) $d['closingBalance']];

        return Excel::download(new ListExport(
            ['Date', 'Type', 'Description', 'Bank', 'Reference', 'Debit', 'Credit', 'Balance'], $rows
        ), "daily-tracker-{$from}-to-{$to}.xlsx");
    }

    private function data(Request $request): array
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
                'bank_id'     => $p->bank_account_id,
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
                'bank_id'     => $r->bank_account_id,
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
                'bank_id'     => $a->bank_account_id,
            ]);

        $entries = $payments->concat($receipts)->concat($adjustments)->sortBy('date')->values();

        // Opening / closing come from the shared BalanceService (respects each bank's
        // opening_balance_date, includes adjustments, works for any date range).
        $balances       = new BalanceService();
        $bankAccounts   = $balances->banks();
        $daySummary     = $balances->series($fromDate, $toDate);
        $openingBalance = $balances->opening($fromDate);
        $closingBalance = $balances->closing($toDate);

        // Running balance per entry, restarted from each day's opening balance.
        $entriesWithBalance = collect();
        $byDay = $entries->groupBy('date');
        foreach ($byDay as $date => $dayEntries) {
            $running = $daySummary[$date]['opening'] ?? 0;
            foreach ($dayEntries as $entry) {
                if ($balances->counted($entry['bank_id'] ?? null, $date)) {
                    $running += $entry['credit'] - $entry['debit'];
                }
                $entriesWithBalance->push(array_merge($entry, ['balance' => $running]));
            }
        }
        return compact(
            'entriesWithBalance', 'fromDate', 'toDate', 'search',
            'openingBalance', 'closingBalance', 'daySummary', 'bankAccounts'
        );
    }
}
