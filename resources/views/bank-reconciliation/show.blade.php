@extends('layouts.app')
@section('title', 'Statement — ' . $bankStatement->file_name)
@section('page-title', 'Bank Statement')
@section('breadcrumb', 'Bank Reconciliation / ' . $bankStatement->file_name)

@section('content')
{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
    @php
        $matched   = $bankStatement->items->where('matched_type', '!=', 'unmatched')->count();
        $unmatched = $bankStatement->items->where('matched_type', 'unmatched')->count();
        $total     = $bankStatement->items->count();
        $pct       = $total ? round($matched / $total * 100) : 0;
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Items</div>
        <div class="text-lg font-bold text-slate-800">{{ $total }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Matched</div>
        <div class="text-lg font-bold text-green-600">{{ $matched }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Unmatched</div>
        <div class="text-lg font-bold text-red-600">{{ $unmatched }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Match Rate</div>
        <div class="text-lg font-bold text-indigo-700">{{ $pct }}%</div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table data-table data-page-size="30" class="w-full text-sm">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50">
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Date</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Narration</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Debit</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Credit</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Balance</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @forelse($items as $item)
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ $item->transaction_date->format('d M Y') }}</td>
                <td class="px-5 py-3 max-w-xs">
                    <div class="text-slate-700 truncate">{{ $item->narration ?: '—' }}</div>
                </td>
                <td class="px-5 py-3 text-right {{ $item->debit > 0 ? 'text-red-600 font-semibold' : 'text-slate-300' }}">
                    {{ $item->debit > 0 ? '₹' . number_format($item->debit, 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right {{ $item->credit > 0 ? 'text-green-600 font-semibold' : 'text-slate-300' }}">
                    {{ $item->credit > 0 ? '₹' . number_format($item->credit, 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right text-slate-600">
                    {{ $item->balance > 0 ? '₹' . number_format($item->balance, 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-center">
                    @if($item->matched_type === 'unmatched')
                        <span class="inline-flex px-2 py-0.5 bg-orange-100 text-orange-700 text-xs font-semibold rounded-full">Unmatched</span>
                    @elseif($item->matched_type === 'payment')
                        <span class="inline-flex px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">Payment</span>
                    @elseif($item->matched_type === 'receipt')
                        <span class="inline-flex px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded-full">Receipt</span>
                    @else
                        <span class="inline-flex px-2 py-0.5 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full">{{ ucfirst($item->matched_type) }}</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">No items found</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($items->hasPages())
    <div class="px-5 py-4 border-t border-slate-100">{{ $items->links() }}</div>
    @endif
</div>
@endsection
