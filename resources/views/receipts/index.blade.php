@extends('layouts.app')
@section('title', 'Receipts')
@section('page-title', 'Receipts')
@section('breadcrumb', 'Track incoming payments and receipts')

@section('header-actions')
    <a href="{{ route('receipts.export', request()->query()) }}" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        Export Excel
    </a>
    <button onclick="document.getElementById('bulkModal').style.display='flex'" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        Bulk Upload
    </button>
@endsection

@section('content')

{{-- Bulk Upload Modal --}}
<div id="bulkModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:200; align-items:center; justify-content:center;">
    <div style="background:#1a1a1a; border:1px solid #2e2e2e; border-radius:1rem; padding:1.75rem; width:100%; max-width:500px; position:relative;">
        <button onclick="document.getElementById('bulkModal').style.display='none'"
                style="position:absolute; top:1rem; right:1rem; background:none; border:none; color:#666; cursor:pointer; font-size:1.25rem; line-height:1;">&times;</button>
        <h3 style="color:#e0e0e0; font-size:1rem; font-weight:700; margin:0 0 0.5rem;">Bulk Upload Receipts</h3>
        <p style="color:#999; font-size:0.78rem; margin:0 0 1.25rem;">
            Upload an Excel or CSV file. Each row becomes a receipt entry. Rows dated before the bank's opening balance date are skipped.
            <a href="{{ route('bulk.receipts-sample') }}" style="color:#F5C518; text-decoration:none;">Download sample file →</a>
        </p>
        <form method="POST" action="{{ route('bulk.upload-receipts') }}" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.4rem;">Bank Account <span style="color:#f87171;">*</span> <span style="color:#666;">(used for rows with no Bank column value)</span></label>
                <select name="bank_account_id" required>
                    <option value="">Select bank account...</option>
                    @foreach($bankAccounts as $bank)
                        <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom:1.25rem;">
                <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.4rem;">File (Excel / CSV) <span style="color:#f87171;">*</span></label>
                <input type="file" name="bulk_file" required accept=".xlsx,.xls,.csv"
                       style="font-size:0.8rem; color:#ccc;">
                <div style="font-size:0.68rem; color:#666; margin-top:0.4rem;">Columns: Date · Received From · Amount · Reference/UTR · Remarks · Bank (optional: bank name or account no.)</div>
            </div>
            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn-gold" style="flex:1; justify-content:center;">Upload & Create</button>
                <button type="button" onclick="document.getElementById('bulkModal').style.display='none'" class="btn-dark" style="flex:1; justify-content:center;">Cancel</button>
            </div>
        </form>
    </div>
</div>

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
            <table data-table data-page-size="20" class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50">
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Receipt #</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Date</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">From</th>
                        <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Amount</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Reference</th>
                        <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Recon</th>
                        <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Actions</th>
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
                        <td class="px-4 py-3 text-right font-semibold text-green-700">₹{{ money($receipt->amount) }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $receipt->reference_number ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($receipt->is_reconciled)
                                <span class="inline-flex px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full font-medium">Yes</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 bg-slate-100 text-slate-500 text-xs rounded-full">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('receipts.show', $receipt) }}" class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">View</a>
                                @if(auth()->user()->canManageReceipts())
                                    <a href="{{ route('receipts.edit', $receipt) }}" class="text-amber-600 hover:text-amber-800 text-xs font-medium">Edit</a>
                                    <form method="POST" action="{{ route('receipts.destroy', $receipt) }}" onsubmit="return confirm('Delete this receipt?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium">Delete</button>
                                    </form>
                                @endif
                            </div>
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

@push('scripts')
<script>
document.getElementById('bulkModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
</script>
@endpush

@endsection
