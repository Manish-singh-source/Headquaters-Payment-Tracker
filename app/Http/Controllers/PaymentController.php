<?php

namespace App\Http\Controllers;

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
        $query = Payment::with('requestedBy', 'approvedBy', 'bankAccount')
            ->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('payee', 'like', "%{$request->search}%")
                  ->orWhere('payment_number', 'like', "%{$request->search}%");
            });
        }
        if ($request->from_date) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        $payments = $query->paginate(20)->withQueryString();
        $bankAccounts = BankAccount::where('is_active', true)->get();

        return view('payments.index', compact('payments', 'bankAccounts'));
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
        abort_unless($payment->status === 'pending', 403, 'Only pending payments can be edited.');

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
        abort_unless($payment->status === 'pending', 403, 'Only pending payments can be edited.');

        $validated = $request->validate([
            'payment_date'      => 'required|date',
            'payee'             => 'required|string|max:255',
            'description'       => 'nullable|string',
            'amount_due'        => 'required|numeric|min:0.01',
            'amount_to_release' => 'required|numeric|min:0.01',
            'bank_account_id'   => 'required|exists:bank_accounts,id',
            'remarks'           => 'nullable|string',
        ]);

        $payment->update($validated);

        return redirect()->route('payments.index')->with('success', 'Payment request updated successfully.');
    }

    public function show(Payment $payment)
    {
        $payment->load('requestedBy', 'approvedBy', 'paidBy', 'bankAccount', 'paymentAdvice');
        return view('payments.show', compact('payment'));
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

        $request->validate(['rejection_reason' => 'required|string']);

        $payment->update([
            'status'           => 'rejected',
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Payment rejected.');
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

    public function generateAdvice(Payment $payment)
    {
        abort_unless($payment->status === 'paid', 422, 'Payment must be paid first.');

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
