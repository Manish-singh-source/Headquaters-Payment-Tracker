<?php

namespace App\Http\Controllers;

use App\Exports\PaymentsBulkSampleExport;
use App\Exports\ReceiptsBulkSampleExport;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class BulkUploadController extends Controller
{
    public function paymentsSample()
    {
        return Excel::download(new PaymentsBulkSampleExport, 'payments-bulk-sample.xlsx');
    }

    public function receiptsSample()
    {
        return Excel::download(new ReceiptsBulkSampleExport, 'receipts-bulk-sample.xlsx');
    }

    public function uploadPayments(Request $request)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        $request->validate([
            'bulk_file'       => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'mark_paid'       => 'nullable|boolean',
        ]);

        // Historical data (already paid): needs an approver, and is booked as Paid on the row's date
        $markPaid = $request->boolean('mark_paid');
        abort_if($markPaid && ! Auth::user()->isApprover(), 403, 'Only an approver can import already-paid payments.');

        $banks   = BankAccount::where('is_active', true)->get();
        $default = $banks->firstWhere('id', (int) $request->bank_account_id);
        $rows    = $this->parseFile($request->file('bulk_file'));

        $created = 0;
        $errors  = [];

        foreach ($rows as $i => $row) {
            $rowNum = $i + 2; // 1-indexed, row 1 is header
            try {
                $date   = $this->parseDate($row[0] ?? '');
                $payee  = trim($row[1] ?? '');
                $due    = $this->amount($row[2] ?? 0);
                $rel    = $this->amount($row[3] ?? 0);
                $remark = trim($row[4] ?? '');

                if (! $date || ! $payee || $rel <= 0) {
                    $errors[] = "Row $rowNum: Date, Payee and Amount to Release are required.";
                    continue;
                }

                $bank = $this->resolveBank($row[5] ?? '', $banks, $default);
                if (! $bank) {
                    $errors[] = "Row $rowNum: Bank '" . trim($row[5] ?? '') . "' not found.";
                    continue;
                }
                if ($bank->opening_balance_date && $date < $bank->opening_balance_date->toDateString()) {
                    $errors[] = "Row $rowNum: Date is before {$bank->name} opening balance date (" . $bank->opening_balance_date->format('d/m/Y') . ').';
                    continue;
                }

                $dup = Payment::where('bank_account_id', $bank->id)->whereDate('payment_date', $date)
                    ->where('payee', $payee)->where('amount_to_release', $rel)->where('status', '!=', 'rejected')->exists();
                if ($dup) {
                    $errors[] = "Row $rowNum: Duplicate of an existing payment (same date, payee, amount, bank).";
                    continue;
                }

                Payment::create([
                    'payment_number'    => Payment::generateNumber(),
                    'payment_date'      => $date,
                    'payee'             => $payee,
                    'amount_due'        => $due ?: $rel,
                    'amount_to_release' => $rel,
                    'remarks'           => $remark ?: null,
                    'bank_account_id'   => $bank->id,
                    'requested_by'      => Auth::id(),
                    'status'            => $markPaid ? 'paid' : 'pending',
                    'approved_by'       => $markPaid ? Auth::id() : null,
                    'approved_at'       => $markPaid ? Carbon::parse($date)->setTime(12, 0) : null,
                    'paid_by'           => $markPaid ? Auth::id() : null,
                    'paid_at'           => $markPaid ? Carbon::parse($date)->setTime(12, 0) : null,
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row $rowNum: " . $e->getMessage();
            }
        }

        $msg = "$created payment(s) uploaded successfully" . ($markPaid ? ' as Paid (historical).' : '.');
        if ($errors) {
            $msg .= ' Skipped ' . count($errors) . ' row(s): ' . implode(' | ', array_slice($errors, 0, 5));
        }

        return redirect()->route('payments.index')->with('success', $msg);
    }

    public function uploadReceipts(Request $request)
    {
        abort_unless(Auth::user()->canManageReceipts(), 403);
        $request->validate([
            'bulk_file'       => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        $banks   = BankAccount::where('is_active', true)->get();
        $default = $banks->firstWhere('id', (int) $request->bank_account_id);
        $rows    = $this->parseFile($request->file('bulk_file'));

        $created = 0;
        $errors  = [];

        foreach ($rows as $i => $row) {
            $rowNum = $i + 2;
            try {
                $date   = $this->parseDate($row[0] ?? '');
                $debtor = trim($row[1] ?? '');
                $amount = $this->amount($row[2] ?? 0);
                $ref    = trim($row[3] ?? '');
                $remark = trim($row[4] ?? '');

                if (! $date || ! $debtor || $amount <= 0) {
                    $errors[] = "Row $rowNum: Date, Debtor and Amount are required.";
                    continue;
                }

                $bank = $this->resolveBank($row[5] ?? '', $banks, $default);
                if (! $bank) {
                    $errors[] = "Row $rowNum: Bank '" . trim($row[5] ?? '') . "' not found.";
                    continue;
                }
                if ($bank->opening_balance_date && $date < $bank->opening_balance_date->toDateString()) {
                    $errors[] = "Row $rowNum: Date is before {$bank->name} opening balance date (" . $bank->opening_balance_date->format('d/m/Y') . ').';
                    continue;
                }

                $dup = Receipt::where('bank_account_id', $bank->id)->whereDate('receipt_date', $date)
                    ->where('debtor', $debtor)->where('amount', $amount)->exists();
                if ($dup) {
                    $errors[] = "Row $rowNum: Duplicate of an existing receipt (same date, debtor, amount, bank).";
                    continue;
                }

                Receipt::create([
                    'receipt_number'   => Receipt::generateNumber(),
                    'receipt_date'     => $date,
                    'debtor'           => $debtor,
                    'amount'           => $amount,
                    'reference_number' => $ref ?: null,
                    'remarks'          => $remark ?: null,
                    'bank_account_id'  => $bank->id,
                    'created_by'       => Auth::id(),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row $rowNum: " . $e->getMessage();
            }
        }

        $msg = "$created receipt(s) uploaded successfully.";
        if ($errors) {
            $msg .= ' Skipped ' . count($errors) . ' row(s): ' . implode(' | ', array_slice($errors, 0, 5));
        }

        return redirect()->route('receipts.index')->with('success', $msg);
    }

    // ── Helpers ──────────────────────────────────────────────

    private function parseFile(\Illuminate\Http\UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'csv') {
            $rows = [];
            $handle = fopen($file->getRealPath(), 'r');
            $first  = true;
            while (($line = fgetcsv($handle)) !== false) {
                if ($first) { $first = false; continue; } // skip header
                $rows[] = $line;
            }
            fclose($handle);
            return array_filter($rows, fn($r) => array_filter($r));
        }

        // xlsx / xls via PhpSpreadsheet
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows  = [];
        $firstRow = true;
        foreach ($sheet->getRowIterator() as $row) {
            if ($firstRow) { $firstRow = false; continue; }
            $cells = [];
            foreach ($row->getCellIterator() as $cell) {
                $val = $cell->getValue();
                // Handle Excel date serials
                if (is_numeric($val) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                    $val = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('d/m/Y');
                }
                $cells[] = $val;
            }
            if (array_filter($cells)) $rows[] = $cells;
        }
        return $rows;
    }

    /** "1,25,000.50", "₹ 5,000", "5000" -> float */
    private function amount(mixed $val): float
    {
        if (is_numeric($val)) {
            return (float) $val;
        }
        return (float) preg_replace('/[^0-9.\-]/', '', (string) $val);
    }

    /** Optional "Bank" column: match by name, bank name or account number; blank = dropdown default. */
    private function resolveBank(mixed $val, $banks, ?BankAccount $default): ?BankAccount
    {
        $val = mb_strtolower(trim((string) $val));
        if ($val === '') {
            return $default;
        }
        return $banks->first(fn($b) => in_array($val, array_filter([
            mb_strtolower((string) $b->name),
            mb_strtolower((string) $b->bank_name),
            mb_strtolower((string) $b->account_number),
        ]), true));
    }

    private function parseDate(mixed $val): ?string
    {
        if (! $val) return null;
        $val = trim((string) $val);
        // Try common formats
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'm/d/Y'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $val);
                if ($d) return $d->toDateString();
            } catch (\Throwable) {}
        }
        return null;
    }
}
