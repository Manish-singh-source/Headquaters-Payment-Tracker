@extends('layouts.app')
@section('title', 'Bank Reconciliation')
@section('page-title', 'Bank Reconciliation')
@section('breadcrumb', 'Upload bank statements and reconcile transactions')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- Upload + Adjustment Forms --}}
    <div class="xl:col-span-1 space-y-4">

        {{-- Upload Statement --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Upload Bank Statement</h3>
            <form method="POST" action="{{ route('bank-reconciliation.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Bank Account</label>
                    <select name="bank_account_id" required
                            class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <option value="">Select account...</option>
                        @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Statement File (Excel/CSV)</label>
                    <input type="file" name="statement_file" required accept=".xlsx,.xls,.csv"
                           class="w-full text-sm text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-xs text-slate-400 mt-1">Columns: Date, Narration, Debit, Credit, Balance</p>
                    <a href="{{ route('bank-reconciliation.sample') }}" class="inline-flex items-center mt-2 text-xs font-medium text-indigo-600 hover:text-indigo-800">
                        Download sample Excel file
                    </a>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Upload & Auto-Match
                </button>
            </form>
        </div>

        {{-- Manual Adjustment --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Manual Adjustment</h3>
            <form method="POST" action="{{ route('bank-reconciliation.adjustment') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Date</label>
                    <input type="date" name="adjustment_date" value="{{ date('Y-m-d') }}" required
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Type</label>
                    <select name="type" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <option value="credit">Credit (Add to balance)</option>
                        <option value="debit">Debit (Deduct from balance)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Amount (₹)</label>
                    <input type="number" name="amount" required step="0.01" min="0.01" placeholder="0.00"
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Bank Account</label>
                    <select name="bank_account_id" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <option value="">Select account...</option>
                        @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Description</label>
                    <input type="text" name="description" required placeholder="Adjustment reason..."
                           class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <button type="submit" class="w-full bg-slate-700 hover:bg-slate-800 text-white py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Add Adjustment
                </button>
            </form>
        </div>
    </div>

    {{-- Statements List --}}
    <div class="xl:col-span-2">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-800">Uploaded Statements</h3>
            </div>
            <table data-table data-page-size="10" class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">File</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Bank Account</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Uploaded</th>
                        <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">View</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($statements as $statement)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="font-medium text-slate-800">{{ $statement->file_name }}</div>
                        </td>
                        <td class="px-5 py-3 text-slate-600">{{ $statement->bankAccount?->name }}</td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $statement->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-5 py-3 text-center">
                            <a href="{{ route('bank-reconciliation.show', $statement) }}" class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">
                                View Items →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400 text-sm">No statements uploaded yet</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($statements->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $statements->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
