<?php

namespace App\Services;

use App\Models\Adjustment;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for opening / closing balances.
 *
 * Rules
 *  - A bank's opening_balance is its balance at the START of opening_balance_date.
 *  - Only movements dated on/after opening_balance_date are counted (earlier data is
 *    already inside the opening balance, so counting it would double-count).
 *  - Movements: receipts (+), PAID payments by paid_at date (-), adjustments (credit +, debit -).
 *  - Opening of a day = closing of the previous day.
 */
class BalanceService
{
    /** @var Collection<int, BankAccount> */
    private Collection $banks;

    /** @var array<int, array<string, array{received: float, paid: float, adj: float}>> bankId => date => totals */
    private array $moves = [];

    public function __construct(?Collection $banks = null)
    {
        $this->banks = $banks ?? BankAccount::where('is_active', true)->get();
        $this->load();
    }

    public function banks(): Collection
    {
        return $this->banks;
    }

    /** Does a movement on $date for this bank affect the balance? (active bank, on/after its opening date) */
    public function counted(?int $bankId, string $date): bool
    {
        $bank = $bankId ? $this->banks->firstWhere('id', $bankId) : null;
        if (! $bank) {
            return false;
        }
        return ! $bank->opening_balance_date || $date >= $bank->opening_balance_date->toDateString();
    }

    /** Closing balance at the end of $date (all banks, or one bank). */
    public function closing(Carbon|string $date, ?int $bankId = null): float
    {
        $d = $this->d($date);
        $total = 0.0;
        foreach ($this->scope($bankId) as $bank) {
            $bal = (float) $bank->opening_balance;
            foreach ($this->moves[$bank->id] ?? [] as $day => $m) {
                if ($day <= $d) {
                    $bal += $m['received'] - $m['paid'] + $m['adj'];
                }
            }
            $total += $bal;
        }
        return round($total, 2);
    }

    /** Opening balance at the start of $date (= closing of previous day). */
    public function opening(Carbon|string $date, ?int $bankId = null): float
    {
        return $this->closing(Carbon::parse($this->d($date))->subDay(), $bankId);
    }

    /** Totals + opening/closing for a date range (inclusive). */
    public function period(Carbon|string $from, Carbon|string $to, ?int $bankId = null): array
    {
        $f = $this->d($from);
        $t = $this->d($to);
        $received = $paid = $adj = 0.0;
        foreach ($this->scope($bankId) as $bank) {
            foreach ($this->moves[$bank->id] ?? [] as $day => $m) {
                if ($day >= $f && $day <= $t) {
                    $received += $m['received'];
                    $paid     += $m['paid'];
                    $adj      += $m['adj'];
                }
            }
        }
        return [
            'opening'     => $this->opening($f, $bankId),
            'received'    => round($received, 2),
            'paid'        => round($paid, 2),
            'adjustments' => round($adj, 2),
            'net'         => round($received - $paid + $adj, 2),
            'closing'     => $this->closing($t, $bankId),
        ];
    }

    /** One row per day, with running opening/closing. Keyed by Y-m-d. */
    public function series(Carbon|string $from, Carbon|string $to, ?int $bankId = null): array
    {
        $cursor = Carbon::parse($this->d($from));
        $end    = Carbon::parse($this->d($to));

        $daily = [];
        foreach ($this->scope($bankId) as $bank) {
            foreach ($this->moves[$bank->id] ?? [] as $day => $m) {
                $daily[$day]['received'] = ($daily[$day]['received'] ?? 0) + $m['received'];
                $daily[$day]['paid']     = ($daily[$day]['paid'] ?? 0) + $m['paid'];
                $daily[$day]['adj']      = ($daily[$day]['adj'] ?? 0) + $m['adj'];
            }
        }

        $running = $this->opening($cursor, $bankId);
        $rows = [];
        while ($cursor <= $end) {
            $key = $cursor->toDateString();
            $m = $daily[$key] ?? ['received' => 0.0, 'paid' => 0.0, 'adj' => 0.0];
            $open = $running;
            $running = round($running + $m['received'] - $m['paid'] + $m['adj'], 2);
            $rows[$key] = [
                'date'        => $key,
                'opening'     => round($open, 2),
                'received'    => round($m['received'], 2),
                'paid'        => round($m['paid'], 2),
                'adjustments' => round($m['adj'], 2),
                'closing'     => $running,
            ];
            $cursor->addDay();
        }
        return $rows;
    }

    // ── internals ────────────────────────────────────────────

    private function scope(?int $bankId): Collection
    {
        return $bankId ? $this->banks->where('id', $bankId) : $this->banks;
    }

    private function d(Carbon|string $date): string
    {
        return $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();
    }

    private function load(): void
    {
        $ids = $this->banks->pluck('id')->all();
        if (! $ids) {
            return;
        }

        $openingDates = $this->banks->mapWithKeys(fn ($b) => [
            $b->id => $b->opening_balance_date ? $b->opening_balance_date->toDateString() : '0000-00-00',
        ])->all();

        $add = function ($bankId, $day, string $field, $amount) use ($openingDates) {
            if (! $day || $day < ($openingDates[$bankId] ?? '0000-00-00')) {
                return; // before the bank's opening date: already inside the opening balance
            }
            $this->moves[$bankId][$day] ??= ['received' => 0.0, 'paid' => 0.0, 'adj' => 0.0];
            $this->moves[$bankId][$day][$field] += (float) $amount;
        };

        Receipt::whereIn('bank_account_id', $ids)
            ->selectRaw('bank_account_id, DATE(receipt_date) as d, SUM(amount) as t')
            ->groupBy('bank_account_id', 'd')->get()
            ->each(fn ($r) => $add($r->bank_account_id, $r->d, 'received', $r->t));

        Payment::whereIn('bank_account_id', $ids)->where('status', 'paid')->whereNotNull('paid_at')
            ->selectRaw('bank_account_id, DATE(paid_at) as d, SUM(amount_to_release) as t')
            ->groupBy('bank_account_id', 'd')->get()
            ->each(fn ($r) => $add($r->bank_account_id, $r->d, 'paid', $r->t));

        Adjustment::whereIn('bank_account_id', $ids)
            ->selectRaw('bank_account_id, DATE(adjustment_date) as d, type, SUM(amount) as t')
            ->groupBy('bank_account_id', 'd', 'type')->get()
            ->each(fn ($r) => $add($r->bank_account_id, $r->d, 'adj', $r->type === 'credit' ? $r->t : -$r->t));

        foreach ($this->moves as &$days) {
            ksort($days);
        }
    }
}
