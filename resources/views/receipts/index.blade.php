@extends('layouts.app')
@section('title', 'Receipts')
@section('page-title', 'Receipts')
@section('breadcrumb', 'Track incoming payments and receipts')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- Add Receipt Form --}}
    <div class="xl:col-span-1">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Add New Receipt</h3>
            <form method="POST" action="{{ route('receipts.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Date <span class="text-red-500">*</span></label>
                    <input type="date" name="receipt_date" value="{{ old('receipt_date', date('Y-m-d')) }}" required
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">From (Debtor) <span class="text-red-500">*</span></label>
                    <input type="text" name="debtor" value="{{ old('debtor') }}" required placeholder="Who paid..."
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Amount (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount" value="{{ old('amount') }}" required step="0.01" min="0.01" placeholder="0.00"
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Reference / UTR</label>
                    <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="Transaction reference..."
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Bank Account <span class="text-red-500">*</span></label>
                    <select name="bank_account_id" required
                            class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <option value="">Select account...</option>
                        @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Remarks</label>
                    <textarea name="remarks" rows="2" placeholder="Notes..."
                              class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 resize-none">{{ old('remarks') }}</textarea>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Add Receipt
                </button>
            </form>
        </div>
    </div>

    {{-- Receipts List --}}
    <div class="xl:col-span-2">
        {{-- Filter --}}
        <div class="bg-white rounded-xl border border-slate-200 p-4 mb-4 shadow-sm">
            <form method="GET" class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Debtor or reference..."
                           class="w-44 text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">From</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">To</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
                <a href="{{ route('receipts.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2 rounded-lg text-sm font-medium">Reset</a>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50">
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Receipt #</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Date</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">From</th>
                        <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Amount</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Reference</th>
                        <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Recon</th>
                        <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($receipts as $receipt)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $receipt->receipt_number }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $receipt->receipt_date->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $receipt->debtor }}</div>
                            @if($receipt->remarks)<div class="text-xs text-slate-400 truncate max-w-xs">{{ $receipt->remarks }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-green-700">₹{{ number_format($receipt->amount, 2) }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $receipt->reference_number ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($receipt->is_reconciled)
                                <span class="inline-flex px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full font-medium">Yes</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 bg-slate-100 text-slate-500 text-xs rounded-full">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <form method="POST" action="{{ route('receipts.destroy', $receipt) }}" onsubmit="return confirm('Delete this receipt?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-600 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400 text-sm">No receipts found</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($receipts->hasPages())
            <div class="px-4 py-4 border-t border-slate-100">{{ $receipts->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
