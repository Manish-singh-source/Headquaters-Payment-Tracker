<?php

namespace App\Http\Controllers;

use App\Models\Adjustment;
use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\BankStatementItem;
use App\Models\Payment;
use App\Models\Receipt;
use App\Exports\BankStatementSampleExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class BankReconciliationController extends Controller
{
    public function index()
    {
        $bankAccounts = BankAccount::where('is_active', true)->get();
        $statements   = BankStatement::with('bankAccount', 'uploadedBy')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('bank-reconciliation.index', compact('bankAccounts', 'statements'));
    }

    public function downloadSample()
    {
        return Excel::download(new BankStatementSampleExport, 'bank-statement-sample.xlsx');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'statement_file'  => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('statement_file');
        $path = $file->store('bank-statements', 'public');

        $statement = BankStatement::create([
            'bank_account_id' => $request->bank_account_id,
            'file_name'       => $file->getClientOriginalName(),
            'file_path'       => $path,
            'uploaded_by'     => Auth::id(),
        ]);

        // Parse and auto-match
        $this->parseAndMatch($statement, $file);

        return redirect()->route('bank-reconciliation.show', $statement)
            ->with('success', 'Statement uploaded and auto-matched successfully.');
    }

    public function show(BankStatement $bankStatement)
    {
        $bankStatement->load('bankAccount', 'items');
        $items = $bankStatement->items()->orderBy('transaction_date')->paginate(30);
        return view('bank-reconciliation.show', compact('bankStatement', 'items'));
    }

    private function parseAndMatch(BankStatement $statement, $file): void
    {
        try {
            $rows = Excel::toArray([], $file)[0] ?? [];
            $header = array_map('strtolower', array_map('trim', $rows[0] ?? []));

            foreach (array_slice($rows, 1) as $row) {
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));

                $date    = $this->parseDate($data['date'] ?? $data['value date'] ?? null);
                $narr    = $data['narration'] ?? $data['description'] ?? $data['particulars'] ?? '';
                $debit   = (float) ($data['debit'] ?? $data['withdrawal'] ?? 0);
                $credit  = (float) ($data['credit'] ?? $data['deposit'] ?? 0);
                $balance = (float) ($data['balance'] ?? 0);

                if (!$date) continue;

                $item = BankStatementItem::create([
                    'bank_statement_id' => $statement->id,
                    'transaction_date'  => $date,
                    'narration'         => $narr,
                    'debit'             => $debit,
                    'credit'            => $credit,
                    'balance'           => $balance,
                    'matched_type'      => 'unmatched',
                ]);

                $this->tryAutoMatch($item);
            }
        } catch (\Exception $e) {
            // silently fail — user can match manually
        }
    }

    private function tryAutoMatch(BankStatementItem $item): void
    {
        if ($item->debit > 0) {
            // Try to match by UTR in narration
            $payment = Payment::where('status', 'paid')
                ->whereNotNull('utr_number')
                ->where(fn($q) => $q->where('utr_number', 'like', '%' . substr($item->narration ?? '', 0, 20) . '%'))
                ->first();

            if (!$payment) {
                // Match by amount ± 4 days
                $payment = Payment::where('status', 'paid')
                    ->where('amount_to_release', $item->debit)
                    ->whereBetween('paid_at', [
                        $item->transaction_date->subDays(4),
                        $item->transaction_date->addDays(4),
                    ])->first();
            }

            if ($payment) {
                $item->update(['matched_type' => 'payment', 'matched_id' => $payment->id]);
            }
        } elseif ($item->credit > 0) {
            $receipt = Receipt::where('amount', $item->credit)
                ->whereBetween('receipt_date', [
                    $item->transaction_date->subDays(4),
                    $item->transaction_date->addDays(4),
                ])->first();

            if ($receipt) {
                $item->update(['matched_type' => 'receipt', 'matched_id' => $receipt->id]);
            }
        }
    }

    private function parseDate($value): ?string
    {
        if (!$value) return null;
        try {
            if (is_numeric($value)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
            }
            // Try DD/MM/YYYY first (Indian date format)
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $value)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
            }
            // Try DD-MM-YYYY
            if (preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $value)) {
                return \Carbon\Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
            }
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function manualAdjustment(Request $request)
    {
        $request->validate([
            'adjustment_date' => 'required|date',
            'type'            => 'required|in:credit,debit',
            'amount'          => 'required|numeric|min:0.01',
            'description'     => 'required|string',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        Adjustment::create([
            'adjustment_date' => $request->adjustment_date,
            'type'            => $request->type,
            'amount'          => $request->amount,
            'description'     => $request->description,
            'bank_account_id' => $request->bank_account_id,
            'created_by'      => Auth::id(),
        ]);

        return back()->with('success', 'Manual adjustment added.');
    }
}
