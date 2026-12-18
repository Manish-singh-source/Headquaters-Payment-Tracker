<?php

namespace App\Exports;

use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Adjustment;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummaryExport implements FromCollection, WithHeadings, WithStyles
{
    public function __construct(
        private string $period = 'monthly',
        private int $year = 0,
        private int $month = 0
    ) {
        if (!$this->year)  $this->year  = now()->year;
        if (!$this->month) $this->month = now()->month;
    }

    public function collection()
    {
        $rows = collect();

        if ($this->period === 'annual') {
            for ($m = 1; $m <= 12; $m++) {
                $start = Carbon::create($this->year, $m)->startOfMonth();
                $end   = $start->copy()->endOfMonth();
                $rows->push($this->row($start->format('F Y'), $start, $end));
            }
        } elseif ($this->period === 'weekly') {
            $monthStart = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $start = $monthStart->copy()->startOfWeek();

            while ($start <= $monthEnd) {
                $weekEnd = $start->copy()->endOfWeek();
                $rangeStart = $start->greaterThan($monthStart) ? $start->copy() : $monthStart->copy();
                $rangeEnd = $weekEnd->lessThan($monthEnd) ? $weekEnd : $monthEnd->copy()->endOfDay();
                $rows->push($this->row($rangeStart->format('d M') . ' - ' . $rangeEnd->format('d M'), $rangeStart, $rangeEnd));
                $start->addWeek();
            }
        } else {
            $daysInMonth = Carbon::create($this->year, $this->month)->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = Carbon::create($this->year, $this->month, $d);
                $rows->push($this->row($date->format('d M Y'), $date->startOfDay(), $date->copy()->endOfDay()));
            }
        }

        return $rows;
    }

    private function row(string $label, Carbon $start, Carbon $end): array
    {
        $payments  = Payment::where('status', 'paid')->whereBetween('paid_at', [$start, $end])->sum('amount_to_release');
        $receipts  = Receipt::whereBetween('receipt_date', [$start, $end])->sum('amount');
        $adjCredit = Adjustment::where('type', 'credit')->whereBetween('adjustment_date', [$start, $end])->sum('amount');
        $adjDebit  = Adjustment::where('type', 'debit')->whereBetween('adjustment_date', [$start, $end])->sum('amount');
        $net       = $receipts - $payments + $adjCredit - $adjDebit;
        return [$label, $receipts, $payments, $adjCredit - $adjDebit, $net];
    }

    public function headings(): array
    {
        return ['Period', 'Receipts (₹)', 'Payments (₹)', 'Adjustments (₹)', 'Net (₹)'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
