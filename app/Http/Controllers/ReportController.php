<?php

namespace App\Http\Controllers;

use App\Exports\SummaryExport;
use App\Models\BankAccount;
use App\Services\ReportBuilder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $period  = in_array($request->period, ['monthly', 'weekly', 'annual', 'custom'], true) ? $request->period : 'monthly';
        $year    = (int) ($request->year ?? now()->year);
        $month   = (int) ($request->month ?? now()->month);
        $groupBy = $request->group_by ?? 'day';
        $bankId  = $request->bank_id ? (int) $request->bank_id : null;

        $builder = $this->builder($request, $period, $year, $month);
        $data    = $builder->build();

        [$fromDate, $toDate] = $builder->range();
        $fromDate = $fromDate->toDateString();
        $toDate   = $toDate->toDateString();

        $years        = range(now()->year - 2, now()->year + 1);
        $bankAccounts = BankAccount::where('is_active', true)->get();

        return view('reports.index', compact(
            'data', 'period', 'year', 'month', 'years', 'bankAccounts', 'bankId', 'groupBy', 'fromDate', 'toDate'
        ));
    }

    public function export(Request $request)
    {
        $period = in_array($request->period, ['monthly', 'weekly', 'annual', 'custom'], true) ? $request->period : 'monthly';
        $builder = $this->builder($request, $period, (int) $request->input('year', now()->year), (int) $request->input('month', now()->month));

        return Excel::download(
            new SummaryExport($builder),
            'iipl-report-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    private function builder(Request $request, string $period, int $year, int $month): ReportBuilder
    {
        return new ReportBuilder(
            $period, $year, $month,
            $request->from_date, $request->to_date,
            $request->group_by ?? 'day',
            $request->bank_id ? (int) $request->bank_id : null,
        );
    }
}
