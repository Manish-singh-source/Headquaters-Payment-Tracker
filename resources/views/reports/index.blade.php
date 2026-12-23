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
    <form method="GET" id="reportFilter" class="flex flex-wrap gap-4 items-end">
        <div class="w-full sm:w-48">
            <label class="block text-xs font-medium text-slate-600 mb-1">Period</label>
            <select name="period" id="periodSel" onchange="togglePeriod()" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <option value="monthly" {{ $period==='monthly' ? 'selected' : '' }}>Monthly (Day-wise)</option>
                <option value="weekly"  {{ $period==='weekly'  ? 'selected' : '' }}>Weekly</option>
                <option value="annual"  {{ $period==='annual'  ? 'selected' : '' }}>Annual (Month-wise)</option>
                <option value="custom"  {{ $period==='custom'  ? 'selected' : '' }}>Custom date range</option>
            </select>
        </div>

        {{-- Month / Year (monthly, weekly, annual) --}}
        <div class="w-full sm:w-32 js-month">
            <label class="block text-xs font-medium text-slate-600 mb-1">Month</label>
            <select name="month" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                @foreach(range(1,12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-24 js-year">
            <label class="block text-xs font-medium text-slate-600 mb-1">Year</label>
            <select name="year" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>

        {{-- Date range (custom) --}}
        <div class="w-full sm:w-40 js-custom">
            <label class="block text-xs font-medium text-slate-600 mb-1">From date</label>
            <input type="date" name="from_date" id="fromDate" value="{{ $fromDate }}" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <div class="w-full sm:w-40 js-custom">
            <label class="block text-xs font-medium text-slate-600 mb-1">To date</label>
            <input type="date" name="to_date" id="toDate" value="{{ $toDate }}" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
        </div>
        <div class="w-full sm:w-36 js-custom">
            <label class="block text-xs font-medium text-slate-600 mb-1">Group by</label>
            <select name="group_by" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <option value="day"   {{ $groupBy==='day'   ? 'selected' : '' }}>Day</option>
                <option value="week"  {{ $groupBy==='week'  ? 'selected' : '' }}>Week</option>
                <option value="month" {{ $groupBy==='month' ? 'selected' : '' }}>Month</option>
            </select>
        </div>

        {{-- Bank --}}
        <div class="w-full sm:w-52">
            <label class="block text-xs font-medium text-slate-600 mb-1">Bank</label>
            <select name="bank_id" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2.5 pr-8 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <option value="">All banks</option>
                @foreach($bankAccounts as $bank)
                    <option value="{{ $bank->id }}" {{ ($bankId ?? null) == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="h-[42px] bg-indigo-600 hover:bg-indigo-700 text-white px-5 rounded-lg text-sm font-medium">View</button>
        <a href="{{ route('reports.index') }}" class="h-[42px] inline-flex items-center bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 rounded-lg text-sm font-medium">Reset</a>
    </form>

    {{-- Quick ranges --}}
    <div class="flex flex-wrap gap-2 mt-3 items-center">
        <span class="text-xs text-slate-400">Quick range:</span>
        <button type="button" onclick="quickRange('today')"   class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg">Today</button>
        <button type="button" onclick="quickRange('7')"       class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg">Last 7 days</button>
        <button type="button" onclick="quickRange('month')"   class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg">This month</button>
        <button type="button" onclick="quickRange('lastmonth')" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg">Last month</button>
        <button type="button" onclick="quickRange('fy')"      class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg">Financial year (1 Apr → today)</button>
    </div>
</div>

{{-- Summary Totals --}}
@php
    $totalReceipts  = collect($data['rows'])->sum('receipts');
    $totalPayments  = collect($data['rows'])->sum('payments');
    $totalAdj       = collect($data['rows'])->sum('adjustments');
    $totalNet       = collect($data['rows'])->sum('net');
    $periodOpening  = collect($data['rows'])->first()['opening'] ?? 0;
    $periodClosing  = collect($data['rows'])->last()['closing'] ?? 0;
@endphp
<div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Opening Balance</div>
        <div class="text-lg font-bold text-slate-700">₹{{ money($periodOpening) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Receipts</div>
        <div class="text-lg font-bold text-green-600">₹{{ money($totalReceipts) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Total Payments</div>
        <div class="text-lg font-bold text-red-600">₹{{ money($totalPayments) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Adjustments</div>
        <div class="text-lg font-bold text-blue-600">₹{{ money(abs($totalAdj)) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Net Movement</div>
        <div class="text-lg font-bold {{ $totalNet >= 0 ? 'text-green-600' : 'text-red-600' }}">
            {{ $totalNet >= 0 ? '+' : '' }}₹{{ money($totalNet) }}
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs text-slate-400 mb-1">Closing Balance</div>
        <div class="text-lg font-bold {{ $periodClosing < 0 ? 'text-red-600' : 'text-slate-800' }}">₹{{ money($periodClosing) }}</div>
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
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Opening (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Receipts (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Payments (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Adjustments (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Net (₹)</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Closing (₹)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @foreach($data['rows'] as $row)
            <tr class="hover:bg-slate-50 transition-colors {{ ($row['receipts'] + $row['payments'] + abs($row['adjustments'])) == 0 ? 'opacity-40' : '' }}">
                <td class="px-5 py-3 text-slate-700">{{ $row['label'] }}</td>
                <td class="px-5 py-3 text-right text-slate-500">₹{{ money($row['opening']) }}</td>
                <td class="px-5 py-3 text-right {{ $row['receipts'] > 0 ? 'text-green-600 font-semibold' : 'text-slate-300' }}">
                    {{ $row['receipts'] > 0 ? '₹' . money($row['receipts']) : '—' }}
                </td>
                <td class="px-5 py-3 text-right {{ $row['payments'] > 0 ? 'text-red-600 font-semibold' : 'text-slate-300' }}">
                    {{ $row['payments'] > 0 ? '₹' . money($row['payments']) : '—' }}
                </td>
                <td class="px-5 py-3 text-right text-blue-600">
                    {{ $row['adjustments'] != 0 ? '₹' . money($row['adjustments']) : '—' }}
                </td>
                <td class="px-5 py-3 text-right font-semibold {{ $row['net'] > 0 ? 'text-green-700' : ($row['net'] < 0 ? 'text-red-700' : 'text-slate-300') }}">
                    {{ $row['net'] != 0 ? (($row['net'] > 0 ? '+' : '') . '₹' . money($row['net'])) : '—' }}
                </td>
                <td class="px-5 py-3 text-right font-semibold {{ $row['closing'] < 0 ? 'text-red-700' : 'text-slate-800' }}">₹{{ money($row['closing']) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 border-t-2 border-slate-200 font-bold">
                <td class="px-5 py-3 text-slate-700">TOTAL</td>
                <td class="px-5 py-3 text-right text-slate-600">₹{{ money($periodOpening) }}</td>
                <td class="px-5 py-3 text-right text-green-700">₹{{ money($totalReceipts) }}</td>
                <td class="px-5 py-3 text-right text-red-700">₹{{ money($totalPayments) }}</td>
                <td class="px-5 py-3 text-right text-blue-700">₹{{ money($totalAdj) }}</td>
                <td class="px-5 py-3 text-right {{ $totalNet >= 0 ? 'text-green-700' : 'text-red-700' }}">
                    {{ $totalNet >= 0 ? '+' : '' }}₹{{ money($totalNet) }}
                </td>
                <td class="px-5 py-3 text-right {{ $periodClosing < 0 ? 'text-red-700' : 'text-slate-800' }}">₹{{ money($periodClosing) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection

@push('scripts')
<script>
function togglePeriod() {
    const custom = document.getElementById('periodSel').value === 'custom';
    const annual = document.getElementById('periodSel').value === 'annual';
    document.querySelectorAll('.js-custom').forEach(e => e.style.display = custom ? '' : 'none');
    document.querySelectorAll('.js-month').forEach(e => e.style.display = (custom || annual) ? 'none' : '');
    document.querySelectorAll('.js-year').forEach(e => e.style.display = custom ? 'none' : '');
}
function fmt(d) { return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); }
function quickRange(kind) {
    const t = new Date(), y = t.getFullYear(), m = t.getMonth();
    let from = new Date(t), to = new Date(t), group = 'day';
    if (kind === '7') from.setDate(t.getDate() - 6);
    if (kind === 'month') from = new Date(y, m, 1);
    if (kind === 'lastmonth') { from = new Date(y, m - 1, 1); to = new Date(y, m, 0); }
    if (kind === 'fy') { from = new Date(m >= 3 ? y : y - 1, 3, 1); group = 'month'; }
    document.getElementById('periodSel').value = 'custom';
    document.getElementById('fromDate').value = fmt(from);
    document.getElementById('toDate').value = fmt(to);
    document.querySelector('[name=group_by]').value = group;
    document.getElementById('reportFilter').submit();
}
togglePeriod();
</script>
@endpush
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
    tooltip: { y: { formatter: v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) } }
}).render();
</script>
@endpush
