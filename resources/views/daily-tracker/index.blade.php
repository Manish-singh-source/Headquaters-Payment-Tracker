@extends('layouts.app')
@section('title', 'Daily Tracker')
@section('page-title', 'Daily Tracker')
@section('breadcrumb', 'All transactions with running bank balance')

@section('content')
{{-- Filter --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Payee or debtor..."
                   class="w-44 text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ $fromDate->format('Y-m-d') }}"
                   class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ $toDate->format('Y-m-d') }}"
                   class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Apply</button>
        <a href="{{ route('daily-tracker.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2 rounded-lg text-sm font-medium">Reset</a>
    </form>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Credits</div>
        <div class="text-lg font-bold text-green-600">₹{{ number_format($entriesWithBalance->sum('credit'), 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Debits</div>
        <div class="text-lg font-bold text-red-600">₹{{ number_format($entriesWithBalance->sum('debit'), 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Transactions</div>
        <div class="text-lg font-bold text-slate-800">{{ $entriesWithBalance->count() }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Closing Balance</div>
        <div class="text-lg font-bold text-indigo-700">₹{{ number_format($entriesWithBalance->last()['balance'] ?? 0, 2) }}</div>
    </div>
</div>

{{-- Tracker Table --}}
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50">
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Date</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Type</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Description</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Bank</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Debit (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Credit (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Balance (₹)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @forelse($entriesWithBalance as $entry)
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}</td>
                <td class="px-5 py-3">
                    @if($entry['type'] === 'payment')
                        <span class="inline-flex px-2 py-0.5 bg-red-100 text-red-700 text-xs font-semibold rounded-full">Payment</span>
                    @elseif($entry['type'] === 'receipt')
                        <span class="inline-flex px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded-full">Receipt</span>
                    @else
                        <span class="inline-flex px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">Adjustment</span>
                    @endif
                </td>
                <td class="px-5 py-3">
                    <div class="text-slate-800">{{ $entry['description'] }}</div>
                    @if($entry['reference'])<div class="text-xs text-slate-400 font-mono">{{ $entry['reference'] }}</div>@endif
                </td>
                <td class="px-5 py-3 text-xs text-slate-500">{{ $entry['bank'] ?? '—' }}</td>
                <td class="px-5 py-3 text-right {{ $entry['debit'] > 0 ? 'text-red-600 font-semibold' : 'text-slate-300' }}">
                    {{ $entry['debit'] > 0 ? '₹' . number_format($entry['debit'], 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right {{ $entry['credit'] > 0 ? 'text-green-600 font-semibold' : 'text-slate-300' }}">
                    {{ $entry['credit'] > 0 ? '₹' . number_format($entry['credit'], 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right font-semibold {{ $entry['balance'] >= 0 ? 'text-slate-800' : 'text-red-600' }}">
                    ₹{{ number_format($entry['balance'], 2) }}
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400 text-sm">No transactions in this period</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
