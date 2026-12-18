<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Adjustment;
use App\Exports\SummaryExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->period ?? 'monthly';
        $year   = $request->year ?? now()->year;
        $month  = $request->month ?? now()->month;

        $bankAccounts = BankAccount::where('is_active', true)->get();
        $openingBalance = $bankAccounts->sum('opening_balance');

        if ($period === 'weekly') {
            $data = $this->weeklyReport($year, $month);
        } elseif ($period === 'annual') {
            $data = $this->annualReport($year);
        } else {
            $data = $this->monthlyReport($year, $month);
        }

        $years = range(now()->year - 2, now()->year + 1);

        return view('reports.index', compact('data', 'period', 'year', 'month', 'openingBalance', 'years'));
    }

    public function export(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        return Excel::download(
            new SummaryExport($period, $year, $month),
            'iipl-report-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    private function monthlyReport(int $year, int $month): array
    {
        $rows = [];
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($year, $month, $day);
            $rows[] = $this->getDayRow($date);
        }

        return ['rows' => $rows, 'label' => Carbon::create($year, $month)->format('F Y')];
    }

    private function weeklyReport(int $year, int $month): array
    {
        $rows = [];
        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd   = $monthStart->copy()->endOfMonth();
        $start = $monthStart->copy()->startOfWeek();

        while ($start <= $monthEnd) {
            $weekEnd = $start->copy()->endOfWeek();
            $rangeStart = $start->greaterThan($monthStart) ? $start->copy() : $monthStart->copy();
            $rangeEnd = $weekEnd->lessThan($monthEnd) ? $weekEnd : $monthEnd->copy()->endOfDay();
            $payments = Payment::where('status', 'paid')
                ->whereBetween('paid_at', [$rangeStart, $rangeEnd])->sum('amount_to_release');
            $receipts = Receipt::whereBetween('receipt_date', [$rangeStart, $rangeEnd])->sum('amount');
            $adjCredit = Adjustment::where('type', 'credit')->whereBetween('adjustment_date', [$rangeStart, $rangeEnd])->sum('amount');
            $adjDebit  = Adjustment::where('type', 'debit')->whereBetween('adjustment_date', [$rangeStart, $rangeEnd])->sum('amount');
            $rows[] = [
                'label'       => $rangeStart->format('d M') . ' - ' . $rangeEnd->format('d M'),
                'payments'    => $payments,
                'receipts'    => $receipts,
                'adjustments' => $adjCredit - $adjDebit,
                'net'         => $receipts - $payments + $adjCredit - $adjDebit,
            ];
            $start->addWeek();
        }

        return ['rows' => $rows, 'label' => 'Week-wise ' . Carbon::create($year, $month)->format('F Y')];
    }

    private function annualReport(int $year): array
    {
        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($year, $m, 1)->startOfMonth();
            $end   = $start->copy()->endOfMonth();
            $rows[] = array_merge(
                ['label' => $start->format('F')],
                $this->getPeriodTotals($start, $end)
            );
        }
        return ['rows' => $rows, 'label' => 'Annual Report ' . $year];
    }

    private function getDayRow(Carbon $date): array
    {
        return array_merge(
            ['label' => $date->format('d M Y (D)')],
            $this->getPeriodTotals($date->copy()->startOfDay(), $date->copy()->endOfDay())
        );
    }

    private function getPeriodTotals(Carbon $start, Carbon $end): array
    {
        $payments  = Payment::where('status', 'paid')->whereBetween('paid_at', [$start, $end])->sum('amount_to_release');
        $receipts  = Receipt::whereBetween('receipt_date', [$start, $end])->sum('amount');
        $adjCredit = Adjustment::where('type', 'credit')->whereBetween('adjustment_date', [$start, $end])->sum('amount');
        $adjDebit  = Adjustment::where('type', 'debit')->whereBetween('adjustment_date', [$start, $end])->sum('amount');
        return [
            'payments'    => $payments,
            'receipts'    => $receipts,
            'adjustments' => $adjCredit - $adjDebit,
            'net'         => $receipts - $payments + $adjCredit - $adjDebit,
        ];
    }
}
