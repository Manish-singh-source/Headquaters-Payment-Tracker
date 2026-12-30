@extends('layouts.app')
@section('title', 'Payment Advice — ' . $payment->payment_number)
@section('page-title', $payment->payment_advice_generated ? 'Edit Advice Details' : 'Generate Payment Advice')
@section('breadcrumb', 'Payments / ' . $payment->payment_number . ' / Advice')

@section('content')
@php
    $field = 'w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300';
@endphp
<div class="max-w-2xl mx-auto space-y-4">

    {{-- Payment summary --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Payment</div>
                <div class="text-sm font-mono font-medium text-slate-700">{{ $payment->payment_number }}</div>
            </div>
            <div class="col-span-2 md:col-span-1">
                <div class="text-xs text-slate-400 mb-0.5">Payee</div>
                <div class="text-sm font-semibold text-slate-800">{{ $payment->payee }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Final payment</div>
                <div class="text-sm font-bold text-indigo-700">₹{{ money($payment->amount_to_release) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">UTR</div>
                <div class="text-sm font-mono text-slate-700">{{ $payment->utr_number ?? '—' }}</div>
            </div>
        </div>
    </div>

    {{-- Details printed on the advice --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-semibold text-slate-800 mb-1">Invoice &amp; reference details</h2>
        <p class="text-xs text-slate-400 mb-5">These are printed on the payment advice PDF. All fields are optional; blank ones are left out of the PDF.</p>

        <form method="POST" action="{{ route('payments.advice.store', $payment) }}" class="space-y-5"
              x-data="{ invoice: @js((string) old('invoice_amount', $payment->invoice_amount)), paid: {{ (float) $payment->amount_to_release }},
                        get balance() { return Math.round((this.invoice - this.paid) * 100) / 100 },
                        inr(v) { return '₹' + Math.abs(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } }">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Invoice Number</label>
                    <input type="text" name="invoice_number" value="{{ old('invoice_number', $payment->invoice_number) }}" placeholder="e.g. INV-2026-0142" class="{{ $field }}">
                    @error('invoice_number')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Invoice Date</label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', $payment->invoice_date?->format('Y-m-d')) }}" class="{{ $field }}">
                    @error('invoice_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Invoice Amount (₹)</label>
                    <input type="number" name="invoice_amount" x-model="invoice" value="{{ old('invoice_amount', $payment->invoice_amount) }}" step="0.01" min="0.01" placeholder="0.00" class="{{ $field }}">
                    @error('invoice_amount')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Final Payment (₹)</label>
                    <input type="text" value="{{ money($payment->amount_to_release) }}" readonly class="{{ $field }}">
                    <p class="text-xs text-slate-400 mt-1" x-show="invoice !== ''" x-cloak
                       x-text="balance > 0 ? 'Balance pending: ' + inr(balance) : (balance < 0 ? 'Paid over invoice: ' + inr(balance) : 'Invoice fully paid')"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">DN Number (Debit Note)</label>
                    <input type="text" name="dn_number" value="{{ old('dn_number', $payment->dn_number) }}" placeholder="e.g. DN-0031" class="{{ $field }}">
                    @error('dn_number')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">PO / Work Order Number</label>
                    <input type="text" name="po_number" value="{{ old('po_number', $payment->po_number) }}" placeholder="e.g. PO-1180" class="{{ $field }}">
                    @error('po_number')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Additional Information</label>
                <textarea name="additional_info" rows="3" placeholder="Anything else for the advice: GST/TDS note, project, cost centre..." class="{{ $field }} resize-none">{{ old('additional_info', $payment->additional_info) }}</textarea>
                @error('additional_info')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3 pt-1">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium transition-colors">
                    {{ $payment->payment_advice_generated ? 'Save & Download Advice' : 'Generate & Download Advice' }}
                </button>
                <a href="{{ route('payments.show', $payment) }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-6 py-2.5 rounded-lg text-sm font-medium transition-colors">Back</a>
            </div>
        </form>
    </div>
</div>
@endsection
