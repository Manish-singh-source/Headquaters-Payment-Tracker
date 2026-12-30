@extends('layouts.app')
@section('title', isset($payment) ? ($payment->status === 'rejected' ? 'Correct & Resubmit Payment' : 'Edit Payment Request') : 'New Payment Request')
@section('page-title', isset($payment) ? ($payment->status === 'rejected' ? 'Correct & Resubmit Payment' : 'Edit Payment Request') : 'New Payment Request')
@section('breadcrumb', isset($payment) ? 'Payments / Edit Request' : 'Payments / New Request')

@section('content')
<div class="max-w-2xl mx-auto">
    @if(isset($payment) && $payment->status === 'rejected')
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-4">
        <div class="text-sm font-semibold text-red-800">Rejected by {{ $payment->rejectedBy?->name ?? '—' }}@if($payment->rejected_at) on {{ $payment->rejected_at->format('d M Y, h:i A') }}@endif</div>
        <div class="text-sm text-red-700 mt-1"><span class="font-medium">Reason:</span> {{ $payment->rejection_reason }}</div>
        <div class="text-xs text-red-500 mt-2">Fix the details below and save. The payment goes back to approval as pending.</div>
    </div>
    @endif
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ isset($payment) ? route('payments.update', $payment) : route('payments.store') }}" class="space-y-5">
            @csrf
            @if(isset($payment)) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Payment Date <span class="text-red-500">*</span></label>
                    <input type="date" name="payment_date" value="{{ old('payment_date', isset($payment) ? $payment->payment_date->format('Y-m-d') : date('Y-m-d')) }}" required
                           class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('payment_date') border-red-300 @enderror">
                    @error('payment_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bank Account <span class="text-red-500">*</span></label>
                    <select name="bank_account_id" required
                            class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('bank_account_id') border-red-300 @enderror">
                        <option value="">Select bank account...</option>
                        @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}" {{ old('bank_account_id', $payment->bank_account_id ?? '') == $bank->id ? 'selected' : '' }}>
                                {{ $bank->name }} ({{ $bank->bank_name }})
                            </option>
                        @endforeach
                    </select>
                    @error('bank_account_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Payee Name <span class="text-red-500">*</span></label>
                <input type="text" name="payee" value="{{ old('payee', $payment->payee ?? '') }}" required placeholder="Enter payee name..."
                       class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('payee') border-red-300 @enderror">
                @error('payee')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Description</label>
                <textarea name="description" rows="2" placeholder="Purpose of payment..."
                          class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 resize-none">{{ old('description', $payment->description ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Amount to be Paid (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount_due" value="{{ old('amount_due', $payment->amount_due ?? '') }}" required step="0.01" min="0.01" placeholder="0.00"
                           class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('amount_due') border-red-300 @enderror">
                    @error('amount_due')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Amount to be Released (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount_to_release" value="{{ old('amount_to_release', $payment->amount_to_release ?? '') }}" required step="0.01" min="0.01" placeholder="0.00"
                           class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('amount_to_release') border-red-300 @enderror">
                    @error('amount_to_release')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Remarks</label>
                <textarea name="remarks" rows="3" placeholder="Additional notes..."
                          class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 resize-none">{{ old('remarks', $payment->remarks ?? '') }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium transition-colors">
                    {{ isset($payment) ? ($payment->status === 'rejected' ? 'Save & Resubmit for Approval' : 'Save Changes') : 'Submit Request' }}
                </button>
                <a href="{{ route('payments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-6 py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
