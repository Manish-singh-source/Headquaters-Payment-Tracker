@extends('layouts.app')
@section('title', 'Daily Tracker')
@section('page-title', 'Daily Tracker')
@section('breadcrumb', 'All transactions with running bank balance')

@section('header-actions')
    <a href="{{ route('daily-tracker.export', request()->query()) }}" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        Export Excel
    </a>
@endsection

@section('content')

{{-- Filter --}}
<div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem; margin-bottom:1.25rem;">
    <form method="GET" id="filterForm" style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:flex-end;">
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Search</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Payee or debtor..."
                   style="width:11rem;">
        </div>
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">From Date</label>
            <input type="date" name="from_date" value="{{ $fromDate->format('Y-m-d') }}">
        </div>
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">To Date</label>
            <input type="date" name="to_date" value="{{ $toDate->format('Y-m-d') }}">
        </div>
        <button type="submit" class="btn-gold" style="padding:0.5rem 1rem;">Apply</button>
        <a href="{{ route('daily-tracker.index') }}" class="btn-dark" style="padding:0.5rem 1rem;">Reset</a>
        {{-- Quick ranges --}}
        <div style="display:flex; gap:0.4rem; margin-left:0.5rem;">
            <button type="button" onclick="setRange('today')" class="btn-dark" style="padding:0.4rem 0.75rem; font-size:0.72rem;">Today</button>
            <button type="button" onclick="setRange('week')"  class="btn-dark" style="padding:0.4rem 0.75rem; font-size:0.72rem;">This week</button>
            <button type="button" onclick="setRange('month')" class="btn-dark" style="padding:0.4rem 0.75rem; font-size:0.72rem;">This month</button>
        </div>
    </form>
</div>

{{-- Summary Cards --}}
<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:0.75rem; margin-bottom:1.25rem;">
    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
        <div style="font-size:0.72rem; color:#999; margin-bottom:0.3rem;">Opening Balance</div>
        <div style="font-size:1.1rem; font-weight:700; color:#e0e0e0;">₹{{ money($openingBalance) }}</div>
    </div>
    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
        <div style="font-size:0.72rem; color:#999; margin-bottom:0.3rem;">Total Credits</div>
        <div style="font-size:1.1rem; font-weight:700; color:#4ade80;">₹{{ money($entriesWithBalance->sum('credit')) }}</div>
    </div>
    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
        <div style="font-size:0.72rem; color:#999; margin-bottom:0.3rem;">Total Debits</div>
        <div style="font-size:1.1rem; font-weight:700; color:#f87171;">₹{{ money($entriesWithBalance->sum('debit')) }}</div>
    </div>
    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
        <div style="font-size:0.72rem; color:#999; margin-bottom:0.3rem;">Transactions</div>
        <div style="font-size:1.1rem; font-weight:700; color:#e0e0e0;">{{ $entriesWithBalance->count() }}</div>
    </div>
    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
        <div style="font-size:0.72rem; color:#999; margin-bottom:0.3rem;">Closing Balance</div>
        <div style="font-size:1.1rem; font-weight:700; color:{{ $closingBalance < 0 ? '#f87171' : '#F5C518' }};">₹{{ money($closingBalance) }}</div>
    </div>
</div>

{{-- Tracker Table — grouped by day --}}
@php
    $grouped = $entriesWithBalance->groupBy('date');
@endphp

<div style="background:#161616; border:1px solid #222; border-radius:0.75rem; overflow:hidden;">
    <table data-table data-page-size="25" data-table-no-sort="true">
        <thead>
            <tr>
                <th style="text-align:left;">Date</th>
                <th style="text-align:left;">Type</th>
                <th style="text-align:left;">Description</th>
                <th style="text-align:left;">Bank</th>
                <th style="text-align:right;">Debit (₹)</th>
                <th style="text-align:right;">Credit (₹)</th>
                <th style="text-align:right;">Balance (₹)</th>
                <th style="text-align:center;">Action</th>
            </tr>
        </thead>
        <tbody>
        @forelse($grouped as $date => $dayEntries)
            @php
                $dayCredit  = $dayEntries->sum('credit');
                $dayDebit   = $dayEntries->sum('debit');
                $dayOpen    = $daySummary[$date]['opening'] ?? 0;
                $dayClose   = $daySummary[$date]['closing'] ?? 0;
                $isToday    = $date === now()->toDateString();
            @endphp
            {{-- Day header row --}}
            <tr style="background:#1a1500; border-top:1px solid #2a2200;">
                <td colspan="8" style="padding:0.5rem 1rem;">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                        <span style="font-weight:700; color:{{ $isToday ? '#F5C518' : '#e0e0e0' }}; font-size:0.85rem;">
                            {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                            @if($isToday) <span style="font-size:0.68rem; color:#F5C518; font-weight:500;">&nbsp;· Today</span>@endif
                        </span>
                        <span style="font-size:0.72rem; color:#999; display:flex; gap:1.25rem;">
                            <span>Opening <strong style="color:#ccc;">₹{{ money($dayOpen) }}</strong></span>
                            @if($dayCredit > 0)<span>Received <strong style="color:#4ade80;">₹{{ money($dayCredit) }}</strong></span>@endif
                            @if($dayDebit > 0)<span>Paid <strong style="color:#f87171;">₹{{ money($dayDebit) }}</strong></span>@endif
                            <span>Closing <strong style="color:#F5C518;">₹{{ money($dayClose) }}</strong></span>
                        </span>
                    </div>
                </td>
            </tr>
            {{-- Day entries --}}
            @foreach($dayEntries as $entry)
            <tr style="background:#111;">
                <td style="padding:0.55rem 1rem; color:#888; font-size:0.78rem; white-space:nowrap;">
                    {{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}
                </td>
                <td style="padding:0.55rem 1rem;">
                    @if($entry['type'] === 'payment')
                        <span class="chip chip-rejected" style="font-size:0.68rem;">Payment</span>
                    @elseif($entry['type'] === 'receipt')
                        <span class="chip chip-approved" style="font-size:0.68rem;">Receipt</span>
                    @else
                        <span class="chip chip-paid" style="font-size:0.68rem;">Adjustment</span>
                    @endif
                </td>
                <td style="padding:0.55rem 1rem;">
                    <div style="color:#e0e0e0; font-size:0.85rem;">{{ $entry['description'] }}</div>
                    @if($entry['reference'])<div style="font-size:0.72rem; color:#666; font-family:monospace;">{{ $entry['reference'] }}</div>@endif
                </td>
                <td style="padding:0.55rem 1rem; font-size:0.78rem; color:#888;">{{ $entry['bank'] ?? '—' }}</td>
                <td style="padding:0.55rem 1rem; text-align:right; font-weight:600; color:{{ $entry['debit'] > 0 ? '#f87171' : '#2a2a2a' }};">
                    {{ $entry['debit'] > 0 ? '₹' . money($entry['debit']) : '—' }}
                </td>
                <td style="padding:0.55rem 1rem; text-align:right; font-weight:600; color:{{ $entry['credit'] > 0 ? '#4ade80' : '#2a2a2a' }};">
                    {{ $entry['credit'] > 0 ? '₹' . money($entry['credit']) : '—' }}
                </td>
                <td style="padding:0.55rem 1rem; text-align:right; font-weight:700; color:{{ $entry['balance'] >= 0 ? '#e0e0e0' : '#f87171' }};">
                    ₹{{ money($entry['balance']) }}
                </td>
                <td style="padding:0.55rem 1rem; text-align:center;">
                    @if($entry['view_url'])
                        <a href="{{ $entry['view_url'] }}" class="text-xs" style="color:#F5C518;">View</a>
                    @else
                        <span style="color:#555;">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
        @empty
            <tr><td colspan="8" style="padding:3rem; text-align:center; color:#555; font-size:0.85rem;">No transactions in this period</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@endsection

@push('scripts')
<script>
function setRange(range) {
    const today = new Date();
    const fmt = d => d.toISOString().slice(0,10);
    let from, to = fmt(today);
    if (range === 'today') {
        from = fmt(today);
    } else if (range === 'week') {
        const d = new Date(today);
        d.setDate(d.getDate() - ((d.getDay() + 6) % 7));
        from = fmt(d);
    } else {
        from = fmt(new Date(today.getFullYear(), today.getMonth(), 1));
    }
    document.querySelector('[name=from_date]').value = from;
    document.querySelector('[name=to_date]').value   = to;
    document.getElementById('filterForm').submit();
}
</script>
@endpush
