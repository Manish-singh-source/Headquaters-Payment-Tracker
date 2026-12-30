<?php

namespace App\Http\Controllers;

use App\Exports\ListExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\BankAccount;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReceiptController extends Controller
{
    public function index(Request $request)
    {
        $receipts = $this->filtered($request)->paginate(20)->withQueryString();
        $bankAccounts = BankAccount::where('is_active', true)->get();

        return view('receipts.index', compact('receipts', 'bankAccounts'));
    }

    /** Excel download of the list, with the same filters as the page. */
    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn($r) => [
            $r->receipt_number, $r->receipt_date->format('d-m-Y'), $r->debtor, (float) $r->amount,
            $r->reference_number, $r->bankAccount?->name, $r->createdBy?->name, $r->remarks,
        ])->all();

        return Excel::download(new ListExport([
            'Receipt No', 'Date', 'Received From', 'Amount', 'Reference / UTR', 'Bank', 'Added By', 'Remarks',
        ], $rows), 'receipts-' . now()->format('Y-m-d') . '.xlsx');
    }

    private function filtered(Request $request)
    {
        $query = Receipt::with('createdBy', 'bankAccount')->orderBy('receipt_date', 'desc');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('debtor', 'like', "%{$request->search}%")
                  ->orWhere('receipt_number', 'like', "%{$request->search}%")
                  ->orWhere('reference_number', 'like', "%{$request->search}%");
            });
        }
        if ($request->from_date) {
            $query->whereDate('receipt_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('receipt_date', '<=', $request->to_date);
        }

        return $query;
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canManageReceipts(), 403);
        $validated = $request->validate([
            'receipt_date'     => 'required|date',
            'debtor'           => 'required|string|max:255',
            'amount'           => 'required|numeric|min:0.01',
            'reference_number' => 'nullable|string|max:100',
            'bank_account_id'  => 'required|exists:bank_accounts,id',
            'remarks'          => 'nullable|string',
        ]);

        $validated['receipt_number'] = Receipt::generateNumber();
        $validated['created_by'] = Auth::id();

        Receipt::create($validated);

        return back()->with('success', 'Receipt added successfully.');
    }

    public function show(Receipt $receipt)
    {
        $receipt->load('createdBy', 'bankAccount');

        return view('receipts.show', compact('receipt'));
    }

    public function edit(Receipt $receipt)
    {
        abort_unless(Auth::user()->canManageReceipts(), 403);

        $bankAccounts = BankAccount::where('is_active', true)->get();

        return view('receipts.edit', compact('receipt', 'bankAccounts'));
    }

    public function update(Request $request, Receipt $receipt)
    {
        abort_unless(Auth::user()->canManageReceipts(), 403);

        $validated = $request->validate([
            'receipt_date'     => 'required|date',
            'debtor'           => 'required|string|max:255',
            'amount'           => 'required|numeric|min:0.01',
            'reference_number' => 'nullable|string|max:100',
            'bank_account_id'  => 'required|exists:bank_accounts,id',
            'remarks'          => 'nullable|string',
        ]);

        $receipt->update($validated);

        return redirect()->route('receipts.show', $receipt)->with('success', 'Receipt updated successfully.');
    }

    public function destroy(Receipt $receipt)
    {
        abort_unless(Auth::user()->canManageReceipts(), 403);
        $receipt->delete();
        return back()->with('success', 'Receipt deleted.');
    }
}
