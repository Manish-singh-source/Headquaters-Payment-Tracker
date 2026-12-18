@extends('layouts.app')
@section('title', 'Edit Receipt')
@section('page-title', 'Edit Receipt')
@section('breadcrumb', 'Receipts / ' . $receipt->receipt_number)

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="flex items-center justify-between mb-5">
        <h2 class="text-base font-semibold text-slate-800">Edit {{ $receipt->receipt_number }}</h2>
        <a href="{{ route('receipts.show', $receipt) }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
    </div>
    <form method="POST" action="{{ route('receipts.update', $receipt) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf @method('PUT')
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">Date *</label><input type="date" name="receipt_date" value="{{ old('receipt_date', $receipt->receipt_date->format('Y-m-d')) }}" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">From *</label><input type="text" name="debtor" value="{{ old('debtor', $receipt->debtor) }}" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">Amount *</label><input type="number" name="amount" value="{{ old('amount', $receipt->amount) }}" required min="0.01" step="0.01" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">Reference / UTR</label><input type="text" name="reference_number" value="{{ old('reference_number', $receipt->reference_number) }}" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">Bank Account *</label><select name="bank_account_id" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">@foreach($bankAccounts as $bank)<option value="{{ $bank->id }}" @selected(old('bank_account_id', $receipt->bank_account_id) == $bank->id)>{{ $bank->name }}</option>@endforeach</select></div>
        <div><label class="block text-xs font-medium text-slate-600 mb-1.5">Remarks</label><textarea name="remarks" rows="2" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">{{ old('remarks', $receipt->remarks) }}</textarea></div>
        <div class="sm:col-span-2 flex justify-end gap-3 pt-2"><a href="{{ route('receipts.show', $receipt) }}" class="px-4 py-2 rounded-lg text-sm text-slate-600 bg-slate-100">Cancel</a><button class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">Save Changes</button></div>
    </form>
</div>
@endsection
