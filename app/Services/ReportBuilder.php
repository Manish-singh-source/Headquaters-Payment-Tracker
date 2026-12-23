<?php

namespace App\Services;

use Carbon\Carbon;

/** Builds report rows (opening / receipts / payments / adjustments / net / closing). Used by the page and the Excel export. */
class ReportBuilder
{
    private BalanceService $balances;

    /**
     * @param string   $period  monthly | weekly | annual | custom
     * @param ?int     $bankId  limit to one bank (null = all banks)
     * @param string   $groupBy custom range only: day | week | month
     */
    public function __construct(
        private string $period = 'monthly',
        private int $year = 0,
        private int $month = 0,
        private ?string $from = null,
        private ?string $to = null,
        private string $groupBy = 'day',
        private ?int $bankId = null,
    ) {
        $this->year  = $this->year ?: now()->year;
        $this->month = $this->month ?: now()->month;
        $this->balances = new BalanceService();
    }

    /** Custom range actually used (after defaults/validation). */
    public function range(): array
    {
        $from = $this->from ? Carbon::parse($this->from)->startOfDay() : now()->startOfMonth();
        $to   = $this->to   ? Carbon::parse($this->to)->startOfDay()   : now()->startOfDay();
        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 731) {          // keep the page fast: max ~2 years
            $from = $to->copy()->subDays(731);
        }
        return [$from, $to];
    }

    public function build(): array
    {
        return match ($this->period) {
            'weekly' => $this->weekly(),
            'annual' => $this->annual(),
            'custom' => $this->custom(),
            default  => $this->monthly(),
        };
    }

    private function monthly(): array
    {
        $rows = [];
        $first = Carbon::create($this->year, $this->month, 1);
        for ($day = 1; $day <= $first->daysInMonth; $day++) {
            $date = Carbon::create($this->year, $this->month, $day);
            $rows[] = $this->row($date->format('d M Y (D)'), $date, $date);
        }
        return ['rows' => $rows, 'label' => $first->format('F Y')];
    }

    private function weekly(): array
    {
        $monthStart = Carbon::create($this->year, $this->month, 1)->startOfMonth();
        $monthEnd   = $monthStart->copy()->endOfMonth();
        return ['rows' => $this->chunks($monthStart, $monthEnd, 'week'),
                'label' => 'Week-wise ' . $monthStart->format('F Y')];
    }

    private function annual(): array
    {
        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($this->year, $m, 1)->startOfMonth();
            $rows[] = $this->row($start->format('F'), $start, $start->copy()->endOfMonth());
        }
        return ['rows' => $rows, 'label' => 'Annual Report ' . $this->year];
    }

    private function custom(): array
    {
        [$from, $to] = $this->range();
        $group = in_array($this->groupBy, ['day', 'week', 'month'], true) ? $this->groupBy : 'day';
        return ['rows' => $this->chunks($from, $to, $group),
                'label' => $from->format('d M Y') . ' to ' . $to->format('d M Y') . ' (' . $group . '-wise)'];
    }

    /** Split [from, to] into day / week / month pieces, clipped to the range. */
    private function chunks(Carbon $from, Carbon $to, string $group): array
    {
        $rows = [];
        $cursor = $from->copy()->startOfDay();
        while ($cursor <= $to) {
            if ($group === 'day') {
                $start = $end = $cursor->copy();
                $label = $start->format('d M Y (D)');
            } elseif ($group === 'week') {
                $start = $cursor->copy();
                $end   = $cursor->copy()->endOfWeek()->startOfDay();
                $end   = $end->greaterThan($to) ? $to->copy() : $end;
                $label = $start->format('d M') . ' - ' . $end->format('d M');
            } else {
                $start = $cursor->copy();
                $end   = $cursor->copy()->endOfMonth()->startOfDay();
                $end   = $end->greaterThan($to) ? $to->copy() : $end;
                $label = $start->format('d M') . ' - ' . $end->format('d M Y');
            }
            $rows[] = $this->row($label, $start, $end);
            $cursor = $end->copy()->addDay();
        }
        return $rows;
    }

    private function row(string $label, Carbon $start, Carbon $end): array
    {
        $p = $this->balances->period($start, $end, $this->bankId);
        return [
            'label'       => $label,
            'opening'     => $p['opening'],
            'receipts'    => $p['received'],
            'payments'    => $p['paid'],
            'adjustments' => $p['adjustments'],
            'net'         => $p['net'],
            'closing'     => $p['closing'],
        ];
    }
}
