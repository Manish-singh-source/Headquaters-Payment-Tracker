@extends('layouts.app')

@section('title', 'Director Dashboard')
@section('page-title', 'Director Dashboard')
@section('breadcrumb', 'Overview of all payments, receipts & bank balance')

@section('header-actions')
    <a href="{{ route('payments.create') }}" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        New Payment
    </a>
@endsection

@section('content')

{{-- KPI Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">

    <a href="{{ route('bank-reconciliation.index') }}" class="block bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-indigo-300 hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Balance</span>
            <div class="w-8 h-8 bg-indigo-50 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-slate-800">₹{{ number_format($totalBalance, 2) }}</div>
        <div class="text-xs text-slate-400 mt-1">Across {{ $bankAccounts->count() }} bank account(s) · View bank reconciliation</div>
    </a>

    <div onclick="window.location='{{ route('payments.index', ['status' => 'pending']) }}'" role="link" tabindex="0" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-yellow-300 hover:shadow-md transition-all cursor-pointer">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Pending Approvals</span>
            <div class="w-8 h-8 bg-yellow-50 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-slate-800">{{ $pendingPayments->count() }}</div>
        <div class="text-xs text-slate-400 mt-1">₹{{ number_format($pendingPayments->sum('amount_to_release'), 2) }} total</div>
    </div>

    <div onclick="window.location='{{ route('payments.index', ['status' => 'paid', 'from_date' => today()->toDateString(), 'to_date' => today()->toDateString()]) }}'" role="link" tabindex="0" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-red-300 hover:shadow-md transition-all cursor-pointer">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Today Payments</span>
            <div class="w-8 h-8 bg-red-50 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2"/></svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-slate-800">₹{{ number_format($todayPayments, 2) }}</div>
        <div class="text-xs text-slate-400 mt-1">Paid out today</div>
    </div>

    <div onclick="window.location='{{ route('receipts.index', ['from_date' => today()->toDateString(), 'to_date' => today()->toDateString()]) }}'" role="link" tabindex="0" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-green-300 hover:shadow-md transition-all cursor-pointer">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Today Receipts</span>
            <div class="w-8 h-8 bg-green-50 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-slate-800">₹{{ number_format($todayReceipts, 2) }}</div>
        <div class="text-xs text-slate-400 mt-1">Received today</div>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">

    {{-- 60-day Balance Chart --}}
    <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-slate-700">60-Day Balance Trend</h3>
            <span class="text-xs text-slate-400">Running balance</span>
        </div>
        <div id="balanceChart"></div>
    </div>

    {{-- Last 14 days --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-slate-700">Last 14 Days</h3>
        </div>
        <div id="barChart"></div>
    </div>
</div>

{{-- Pending Approvals & Approved Not Paid --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

    {{-- Pending Approvals --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-700">Pending Approvals</h3>
            @if($pendingPayments->count() > 0)
                <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingPayments->count() }}</span>
            @endif
        </div>
        <div class="divide-y divide-slate-50">
            @forelse($pendingPayments as $payment)
            <div class="px-5 py-3 hover:bg-slate-50 transition-colors">
                <div class="flex items-center justify-between">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-slate-800 truncate">{{ $payment->payee }}</div>
                        <div class="text-xs text-slate-400">{{ $payment->payment_number }} · {{ $payment->requestedBy->name }} · {{ $payment->payment_date->format('d M') }}</div>
                    </div>
                    <div class="flex items-center gap-3 ml-3 shrink-0">
                        <div class="text-right">
                            <div class="text-sm font-semibold text-slate-700">₹{{ number_format($payment->amount_to_release, 2) }}</div>
                        </div>
                        @if(auth()->user()->isApprover())
                        <form method="POST" action="{{ route('payments.approve', $payment) }}" class="inline">
                            @csrf
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1.5 rounded-lg font-medium transition-colors">Approve</button>
                        </form>
                        <button onclick="document.getElementById('reject-{{ $payment->id }}').classList.toggle('hidden')"
                                class="bg-red-100 hover:bg-red-200 text-red-700 text-xs px-3 py-1.5 rounded-lg font-medium transition-colors">Reject</button>
                        @endif
                    </div>
                </div>
                @if(auth()->user()->isApprover())
                <div id="reject-{{ $payment->id }}" class="hidden mt-2">
                    <form method="POST" action="{{ route('payments.reject', $payment) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="rejection_reason" placeholder="Reason for rejection..." required
                               class="flex-1 text-xs border border-red-200 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-red-300">
                        <button type="submit" class="bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg font-medium">Reject</button>
                    </form>
                </div>
                @endif
            </div>
            @empty
            <div class="px-5 py-8 text-center text-sm text-slate-400">No pending approvals</div>
            @endforelse
        </div>
    </div>

    {{-- Approved, Not Yet Paid --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-700">Approved — Not Yet Paid</h3>
            @if($approvedNotPaid->count() > 0)
                <span class="bg-blue-100 text-blue-800 text-xs font-bold px-2 py-0.5 rounded-full">{{ $approvedNotPaid->count() }}</span>
            @endif
        </div>
        <div class="divide-y divide-slate-50">
            @forelse($approvedNotPaid as $payment)
            <div class="px-5 py-3 hover:bg-slate-50 transition-colors">
                <div class="flex items-center justify-between">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-slate-800 truncate">{{ $payment->payee }}</div>
                        <div class="text-xs text-slate-400">{{ $payment->payment_number }} · Approved by {{ $payment->approvedBy?->name }}</div>
                    </div>
                    <div class="flex items-center gap-3 ml-3 shrink-0">
                        <div class="text-sm font-semibold text-blue-700">₹{{ number_format($payment->amount_to_release, 2) }}</div>
                        <a href="{{ route('payments.show', $payment) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 text-xs px-3 py-1.5 rounded-lg font-medium transition-colors">Mark Paid</a>
                    </div>
                </div>
            </div>
            @empty
            <div class="px-5 py-8 text-center text-sm text-slate-400">All approved payments are paid</div>
            @endforelse
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// 60-day balance chart
const balanceDates = @json($balanceChart->pluck('date'));
const balanceData  = @json($balanceChart->pluck('balance'));

new ApexCharts(document.getElementById('balanceChart'), {
    chart: { type: 'area', height: 220, toolbar: { show: false }, sparkline: { enabled: false } },
    series: [{ name: 'Balance', data: balanceData }],
    xaxis: { categories: balanceDates, labels: { show: true, style: { fontSize: '10px' }, rotate: -45,
        formatter: (v, i) => (i % 10 === 0) ? v : '' } },
    yaxis: { labels: { formatter: v => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : v.toLocaleString('en-IN')) } },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    stroke: { curve: 'smooth', width: 2 },
    colors: ['#6366f1'],
    dataLabels: { enabled: false },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    tooltip: { y: { formatter: v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 2 }) } }
}).render();

// 14-day bar chart
const barDates    = @json($last14Days->pluck('date'));
const barPayments = @json($last14Days->pluck('payments'));
const barReceipts = @json($last14Days->pluck('receipts'));

new ApexCharts(document.getElementById('barChart'), {
    chart: { type: 'bar', height: 220, toolbar: { show: false }, stacked: false },
    series: [
        { name: 'Payments', data: barPayments },
        { name: 'Receipts', data: barReceipts }
    ],
    xaxis: { categories: barDates, labels: { style: { fontSize: '9px' }, rotate: -45 } },
    yaxis: { labels: { formatter: v => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : v.toLocaleString('en-IN')) } },
    colors: ['#f43f5e', '#22c55e'],
    plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
    dataLabels: { enabled: false },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    legend: { position: 'top', fontSize: '11px' },
    tooltip: { y: { formatter: v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 2 }) } }
}).render();
</script>
@endpush
