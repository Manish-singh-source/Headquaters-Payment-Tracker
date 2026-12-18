@extends('layouts.app')
@section('title', 'Reports & Summary')
@section('page-title', 'Reports & Summary')
@section('breadcrumb', $data['label'])

@section('header-actions')
    <a href="{{ route('reports.export', request()->all()) }}" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export Excel
    </a>
@endsection

@section('content')
{{-- Controls --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form method="GET" class="flex flex-wrap gap-4 items-end">
        <div class="w-full sm:w-44">
            <label class="block text-xs font-medium text-slate-600 mb-1">Period</label>
            <select name="period" onchange="this.form.submit()"
                    class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <option value="monthly"  {{ $period==='monthly'  ? 'selected' : '' }}>Monthly (Day-wise)</option>
                <option value="weekly"   {{ $period==='weekly'   ? 'selected' : '' }}>Weekly</option>
                <option value="annual"   {{ $period==='annual'   ? 'selected' : '' }}>Annual (Month-wise)</option>
            </select>
        </div>
        @if($period !== 'annual')
        <div class="w-full sm:w-32">
            <label class="block text-xs font-medium text-slate-600 mb-1">Month</label>
            <select name="month" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                @foreach(range(1,12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="w-full sm:w-24">
            <label class="block text-xs font-medium text-slate-600 mb-1">Year</label>
            <select name="year" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-[42px] bg-indigo-600 hover:bg-indigo-700 text-white px-5 rounded-lg text-sm font-medium">View</button>
    </form>
</div>

{{-- Summary Totals --}}
@php
    $totalReceipts  = collect($data['rows'])->sum('receipts');
    $totalPayments  = collect($data['rows'])->sum('payments');
    $totalAdj       = collect($data['rows'])->sum('adjustments');
    $totalNet       = collect($data['rows'])->sum('net');
@endphp
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Receipts</div>
        <div class="text-lg font-bold text-green-600">₹{{ number_format($totalReceipts, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Payments</div>
        <div class="text-lg font-bold text-red-600">₹{{ number_format($totalPayments, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Adjustments</div>
        <div class="text-lg font-bold text-blue-600">₹{{ number_format(abs($totalAdj), 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Net Movement</div>
        <div class="text-lg font-bold {{ $totalNet >= 0 ? 'text-green-600' : 'text-red-600' }}">
            {{ $totalNet >= 0 ? '+' : '' }}₹{{ number_format($totalNet, 2) }}
        </div>
    </div>
</div>

{{-- Chart --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-5">
    <div id="reportChart"></div>
</div>

{{-- Table --}}
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table data-table data-page-size="25" class="w-full text-sm">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50">
                <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ ucfirst($period) }} Period</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Receipts (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Payments (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Adjustments (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Net (₹)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @foreach($data['rows'] as $row)
            <tr class="hover:bg-slate-50 transition-colors {{ ($row['receipts'] + $row['payments'] + abs($row['adjustments'])) == 0 ? 'opacity-40' : '' }}">
                <td class="px-5 py-3 text-slate-700">{{ $row['label'] }}</td>
                <td class="px-5 py-3 text-right {{ $row['receipts'] > 0 ? 'text-green-600 font-semibold' : 'text-slate-300' }}">
                    {{ $row['receipts'] > 0 ? '₹' . number_format($row['receipts'], 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right {{ $row['payments'] > 0 ? 'text-red-600 font-semibold' : 'text-slate-300' }}">
                    {{ $row['payments'] > 0 ? '₹' . number_format($row['payments'], 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right text-blue-600">
                    {{ $row['adjustments'] != 0 ? '₹' . number_format($row['adjustments'], 2) : '—' }}
                </td>
                <td class="px-5 py-3 text-right font-semibold {{ $row['net'] > 0 ? 'text-green-700' : ($row['net'] < 0 ? 'text-red-700' : 'text-slate-300') }}">
                    {{ $row['net'] != 0 ? (($row['net'] > 0 ? '+' : '') . '₹' . number_format($row['net'], 2)) : '—' }}
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 border-t-2 border-slate-200 font-bold">
                <td class="px-5 py-3 text-slate-700">TOTAL</td>
                <td class="px-5 py-3 text-right text-green-700">₹{{ number_format($totalReceipts, 2) }}</td>
                <td class="px-5 py-3 text-right text-red-700">₹{{ number_format($totalPayments, 2) }}</td>
                <td class="px-5 py-3 text-right text-blue-700">₹{{ number_format($totalAdj, 2) }}</td>
                <td class="px-5 py-3 text-right {{ $totalNet >= 0 ? 'text-green-700' : 'text-red-700' }}">
                    {{ $totalNet >= 0 ? '+' : '' }}₹{{ number_format($totalNet, 2) }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection

@push('scripts')
<script>
const rows = @json($data['rows']);
const labels   = rows.map(r => r.label);
const receipts = rows.map(r => r.receipts);
const payments = rows.map(r => r.payments);

new ApexCharts(document.getElementById('reportChart'), {
    chart: { type: 'bar', height: 280, toolbar: { show: false } },
    series: [
        { name: 'Receipts', data: receipts },
        { name: 'Payments', data: payments }
    ],
    xaxis: { categories: labels, labels: { style: { fontSize: '10px' }, rotate: -45,
        formatter: (v, i) => (i % Math.ceil(labels.length/20) === 0) ? v : '' } },
    yaxis: { labels: { formatter: v => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : v.toLocaleString('en-IN')) } },
    colors: ['#22c55e', '#f43f5e'],
    plotOptions: { bar: { borderRadius: 3, columnWidth: '70%' } },
    dataLabels: { enabled: false },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    legend: { position: 'top' },
    tooltip: { y: { formatter: v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 2 }) } }
}).render();
</script>
@endpush
