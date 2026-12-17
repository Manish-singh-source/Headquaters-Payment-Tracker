@extends('layouts.app')
@section('title', 'Payments')
@section('page-title', 'Payments')
@section('breadcrumb', 'Manage payment requests and approvals')

@section('header-actions')
    <a href="{{ route('payments.create') }}" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        New Request
    </a>
@endsection

@section('content')
{{-- Filters --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Payee or number..."
                   class="w-48 text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
            <select name="status" class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <option value="">All Status</option>
                <option value="pending"  {{ request('status')=='pending'  ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status')=='approved' ? 'selected' : '' }}>Approved</option>
                <option value="paid"     {{ request('status')=='paid'     ? 'selected' : '' }}>Paid</option>
                <option value="rejected" {{ request('status')=='rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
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
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">Filter</button>
        <a href="{{ route('payments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2 rounded-lg text-sm font-medium transition-colors">Reset</a>
    </form>
</div>

{{-- Table --}}
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50">
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Payment #</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Date</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Payee</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Amount Due</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">To Release</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Requested By</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @forelse($payments as $payment)
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $payment->payment_number }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $payment->payment_date->format('d M Y') }}</td>
                <td class="px-5 py-3">
                    <div class="font-medium text-slate-800">{{ $payment->payee }}</div>
                    @if($payment->remarks)
                        <div class="text-xs text-slate-400 truncate max-w-xs">{{ $payment->remarks }}</div>
                    @endif
                </td>
                <td class="px-5 py-3 text-right text-slate-600">₹{{ number_format($payment->amount_due, 2) }}</td>
                <td class="px-5 py-3 text-right font-semibold text-slate-800">₹{{ number_format($payment->amount_to_release, 2) }}</td>
                <td class="px-5 py-3 text-center">
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $payment->status_badge }}">
                        {{ ucfirst($payment->status) }}
                    </span>
                </td>
                <td class="px-5 py-3 text-xs text-slate-500">{{ $payment->requestedBy?->name }}</td>
                <td class="px-5 py-3 text-center">
                    <a href="{{ route('payments.show', $payment) }}" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-800 text-xs font-medium">
                        View
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-400 text-sm">No payments found</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($payments->hasPages())
    <div class="px-5 py-4 border-t border-slate-100">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
