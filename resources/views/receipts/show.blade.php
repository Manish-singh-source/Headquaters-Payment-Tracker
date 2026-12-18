@extends('layouts.app')
@section('title', 'Receipt ' . $receipt->receipt_number)
@section('page-title', $receipt->receipt_number)
@section('breadcrumb', 'Receipts / ' . $receipt->receipt_number)

@section('header-actions')
    @if(auth()->user()->canManageReceipts())
        <a href="{{ route('receipts.edit', $receipt) }}" class="btn-gold">Edit Receipt</a>
    @endif
@endsection

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="flex items-center justify-between mb-6"><h2 class="text-base font-semibold text-slate-800">Receipt Details</h2><a href="{{ route('receipts.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Back to Receipts</a></div>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-5">
        <div><div class="text-xs text-slate-400">Receipt Number</div><div class="text-sm font-mono text-slate-700">{{ $receipt->receipt_number }}</div></div>
        <div><div class="text-xs text-slate-400">Date</div><div class="text-sm text-slate-700">{{ $receipt->receipt_date->format('d M Y') }}</div></div>
        <div><div class="text-xs text-slate-400">Received From</div><div class="text-sm font-semibold text-slate-800">{{ $receipt->debtor }}</div></div>
        <div><div class="text-xs text-slate-400">Amount</div><div class="text-lg font-bold text-green-700">₹{{ number_format($receipt->amount, 2) }}</div></div>
        <div><div class="text-xs text-slate-400">Bank Account</div><div class="text-sm text-slate-700">{{ $receipt->bankAccount?->name ?? '—' }}</div></div>
        <div><div class="text-xs text-slate-400">Reference</div><div class="text-sm font-mono text-slate-700">{{ $receipt->reference_number ?? '—' }}</div></div>
        @if($receipt->remarks)<div class="col-span-2 md:col-span-3"><div class="text-xs text-slate-400">Remarks</div><div class="text-sm text-slate-700">{{ $receipt->remarks }}</div></div>@endif
    </div>
</div>
@endsection
