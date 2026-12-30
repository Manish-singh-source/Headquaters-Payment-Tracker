<?php

namespace App\Http\Controllers;

use App\Exports\ListExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\PaymentAdvice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = $this->filtered($request)->paginate(20)->withQueryString();
        $bankAccounts = BankAccount::where('is_active', true)->get();

        return view('payments.index', compact('payments', 'bankAccounts'));
    }

    /** Excel download of the list, with the same filters as the page. */
    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn($p) => [
            $p->payment_number, $p->payment_date->format('d-m-Y'), $p->payee,
            (float) $p->amount_due, (float) $p->amount_to_release, ucfirst($p->status),
            $p->paid_at?->format('d-m-Y'), $p->utr_number, $p->bankAccount?->name,
            $p->requestedBy?->name, $p->approvedBy?->name, $p->invoice_number,
            $p->invoice_amount === null ? null : (float) $p->invoice_amount, $p->remarks,
        ])->all();

        return Excel::download(new ListExport([
            'Payment No', 'Date', 'Payee', 'Amount to be Paid', 'Amount to be Released', 'Status',
            'Paid On', 'UTR Number', 'Bank', 'Requested By', 'Approved By', 'Invoice No', 'Invoice Amount', 'Remarks',
        ], $rows), 'payments-' . now()->format('Y-m-d') . '.xlsx');
    }

    private function filtered(Request $request)
    {
        $query = Payment::with('requestedBy', 'approvedBy', 'rejectedBy', 'bankAccount')
            ->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('payee', 'like', "%{$request->search}%")
                  ->orWhere('payment_number', 'like', "%{$request->search}%")
                  ->orWhere('invoice_number', 'like', "%{$request->search}%")
                  ->orWhere('dn_number', 'like', "%{$request->search}%");
            });
        }
        if ($request->from_date) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        return $query;
    }

    public function create()
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        $bankAccounts = BankAccount::where('is_active', true)->get();
        return view('payments.create', compact('bankAccounts'));
    }

    public function edit(Payment $payment)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        abort_unless(in_array($payment->status, ['pending', 'rejected'], true), 403, 'Only pending or rejected payments can be edited.');

        $payment->load('rejectedBy');
        $bankAccounts = BankAccount::where('is_active', true)->get();
        return view('payments.create', compact('payment', 'bankAccounts'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        $validated = $request->validate([
            'payment_date'      => 'required|date',
            'payee'             => 'required|string|max:255',
            'description'       => 'nullable|string',
            'amount_due'        => 'required|numeric|min:0.01',
            'amount_to_release' => 'required|numeric|min:0.01',
            'bank_account_id'   => 'required|exists:bank_accounts,id',
            'remarks'           => 'nullable|string',
        ]);

        $validated['payment_number'] = Payment::generateNumber();
        $validated['requested_by'] = Auth::id();
        $validated['status'] = 'pending';

        Payment::create($validated);

        return redirect()->route('payments.index')
            ->with('success', 'Payment request created successfully.');
    }

    public function update(Request $request, Payment $payment)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        abort_unless(in_array($payment->status, ['pending', 'rejected'], true), 403, 'Only pending or rejected payments can be edited.');

        $validated = $request->validate([
            'payment_date'      => 'required|date',
            'payee'             => 'required|string|max:255',
            'description'       => 'nullable|string',
            'amount_due'        => 'required|numeric|min:0.01',
            'amount_to_release' => 'required|numeric|min:0.01',
            'bank_account_id'   => 'required|exists:bank_accounts,id',
            'remarks'           => 'nullable|string',
        ]);

        // Editing a rejected payment sends it back for approval (the earlier rejection stays on record).
        $resubmit = $payment->status === 'rejected';
        if ($resubmit) {
            $validated['status']         = 'pending';
            $validated['resubmitted_at'] = now();
        }

        $payment->update($validated);

        return redirect()->route('payments.index')->with('success', $resubmit
            ? 'Payment corrected and resubmitted for approval.'
            : 'Payment request updated successfully.');
    }

    public function show(Payment $payment)
    {
        $payment->load('requestedBy', 'approvedBy', 'rejectedBy', 'paidBy', 'bankAccount', 'paymentAdvice');
        return view('payments.show', compact('payment'));
    }

    /** Close a rejected payment without correcting it: hides it from the dashboard and badge, record stays as Rejected. */
    public function dismiss(Payment $payment)
    {
        abort_unless(Auth::user()->canManagePayments() || Auth::user()->isApprover(), 403);
        abort_unless($payment->status === 'rejected', 422, 'Only rejected payments can be dismissed.');

        $payment->update(['dismissed_at' => now()]);

        return back()->with('success', 'Rejected payment dismissed. It stays in the Payments list as Rejected.');
    }

    public function approve(Payment $payment)
    {
        abort_unless(Auth::user()->isApprover(), 403);
        abort_unless($payment->status === 'pending', 422, 'Payment is not pending.');

        $payment->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Payment approved successfully.');
    }

    public function reject(Request $request, Payment $payment)
    {
        abort_unless(Auth::user()->isApprover(), 403);
        abort_unless($payment->status === 'pending', 422, 'Payment is not pending.');

        $request->validate(['rejection_reason' => 'required|string|min:3|max:1000']);

        $payment->update([
            'status'           => 'rejected',
            'rejected_by'      => Auth::id(),
            'rejected_at'      => now(),
            'dismissed_at'     => null,
            'rejection_reason' => trim($request->rejection_reason),
        ]);

        return back()->with('success', 'Payment rejected. The requester will see the reason and can correct and resubmit it.');
    }

    public function markPaid(Request $request, Payment $payment)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        abort_unless($payment->status === 'approved', 422, 'Payment must be approved first.');

        $request->validate([
            'utr_number'      => 'required|string|max:100',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        $payment->update([
            'status'          => 'paid',
            'utr_number'      => $request->utr_number,
            'bank_account_id' => $request->bank_account_id,
            'paid_by'         => Auth::id(),
            'paid_at'         => now(),
        ]);

        return back()->with('success', 'Payment marked as paid.');
    }

    /** Download the advice. First time: ask for the invoice / reference details before generating. */
    public function generateAdvice(Payment $payment)
    {
        abort_unless($payment->status === 'paid', 422, 'Payment must be paid first.');

        if (! $payment->payment_advice_generated) {
            return redirect()->route('payments.advice.form', $payment);
        }

        return $this->buildAdvice($payment);
    }

    /** Form: invoice no., DN no., etc. (prefilled when editing an advice that already exists). */
    public function adviceForm(Payment $payment)
    {
        abort_unless($payment->status === 'paid', 422, 'Payment must be paid first.');
        abort_unless(Auth::user()->canManagePayments() || Auth::user()->isApprover(), 403);

        $payment->load('bankAccount', 'requestedBy');
        return view('payments.advice-form', compact('payment'));
    }

    /** Save the details, then generate and download the advice PDF. */
    public function storeAdvice(Request $request, Payment $payment)
    {
        abort_unless($payment->status === 'paid', 422, 'Payment must be paid first.');
        abort_unless(Auth::user()->canManagePayments() || Auth::user()->isApprover(), 403);

        $data = $request->validate([
            'invoices'          => 'nullable|array|max:30',
            'invoices.*.number' => 'nullable|string|max:100',
            'invoices.*.amount' => 'nullable|numeric|min:0.01|max:9999999999999',
            'invoice_date'      => 'nullable|date',
            'dn_number'         => 'nullable|string|max:100',
            'po_number'         => 'nullable|string|max:100',
            'additional_info'   => 'nullable|string|max:2000',
        ], [], ['invoices.*.amount' => 'invoice amount', 'invoices.*.number' => 'invoice number']);

        // Drop rows left completely blank
        $lines = collect($data['invoices'] ?? [])
            ->filter(fn($l) => array_filter($l))
            ->map(fn($l) => ['number' => $l['number'] ?? null, 'amount' => $l['amount'] ?? null])
            ->values();

        $payment->update([
            'invoices'        => $lines->all() ?: null,
            'invoice_number'  => $lines->pluck('number')->filter()->implode(', ') ?: null,
            'invoice_date'    => $data['invoice_date'] ?? null,
            // A total is only meaningful when every invoice has its amount
            'invoice_amount'  => $lines->isNotEmpty() && $lines->every(fn($l) => $l['amount'] !== null) ? $lines->sum('amount') : null,
            'dn_number'       => $data['dn_number'] ?? null,
            'po_number'       => $data['po_number'] ?? null,
            'additional_info' => $data['additional_info'] ?? null,
        ]);

        return $this->buildAdvice($payment->fresh());
    }

    private function buildAdvice(Payment $payment)
    {
        $advice = PaymentAdvice::firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'advice_number' => PaymentAdvice::generateNumber(),
                'generated_by'  => Auth::id(),
                'generated_at'  => now(),
            ]
        );

        $payment->update(['payment_advice_generated' => true]);

        $pdf = Pdf::loadView('payments.advice-pdf', [
            'payment' => $payment->load('requestedBy', 'approvedBy', 'paidBy', 'bankAccount'),
            'advice'  => $advice,
        ]);

        $fileName = 'payment-advice-' . $advice->advice_number . '.pdf';
        $path = 'payment-advices/' . $fileName;
        \Storage::put('public/' . $path, $pdf->output());
        $advice->update(['pdf_path' => $path]);

        return $pdf->download($fileName);
    }
    public function destroy(Payment $payment)
    {
        abort_unless(Auth::user()->canManagePayments(), 403);
        abort_unless($payment->status === 'pending', 403, 'Only pending payments can be deleted.');
        $payment->delete();
        return back()->with('success', 'Payment deleted.');
    }
}
