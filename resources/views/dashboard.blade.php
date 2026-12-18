@extends('layouts.app')

@section('title', 'Director Dashboard')
@section('page-title', 'Director Dashboard')

@section('header-actions')
    <a href="{{ route('payments.create') }}" class="btn-gold" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
        New Payment
    </a>
@endsection

@section('content')

{{-- ═══ BALANCE HERO ═══ --}}
<div style="display:flex; flex-direction:column; gap:1.5rem; margin-bottom:2.5rem;">
    <div style="display:flex; flex-wrap:wrap; gap:2rem; align-items:flex-start;">

        {{-- Left: balance --}}
        <div style="flex:1; min-width:260px;">
            <div style="font-size:0.75rem; color:#999; margin-bottom:0.5rem;">Current balance, all banks combined</div>
            <div style="font-size:clamp(2rem,5vw,3.25rem); font-weight:800; color:#F5C518; line-height:1; margin-bottom:0.75rem; letter-spacing:-0.02em;">
                ₹{{ number_format($totalBalance, 2) }}
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:1rem; font-size:0.78rem; color:#aaa;">
                <span>Today in &nbsp;<strong style="color:#e0e0e0;">₹{{ number_format($todayReceipts, 2) }}</strong></span>
                <span>Today out &nbsp;<strong style="color:#e0e0e0;">₹{{ number_format($todayPayments, 2) }}</strong></span>
                <span>After approved payments &nbsp;<strong style="color:#F5C518;">₹{{ number_format($afterApprovedBalance, 2) }}</strong></span>
            </div>
        </div>

        {{-- Right: chart --}}
        <div style="flex:1; min-width:280px; max-width:520px;">
            <div style="font-size:0.72rem; color:#888; text-align:right; margin-bottom:0.25rem;">Balance since {{ $balanceChart->first()['date'] ?? '' }}</div>
            <div id="balanceHeroChart"></div>
            <div style="display:flex; justify-content:space-between; font-size:0.72rem; color:#888; margin-top:0.25rem;">
                <span>Low ₹{{ number_format($balanceChart->min('balance'), 2) }}</span>
                <span>High ₹{{ number_format($balanceChart->max('balance'), 2) }}</span>
            </div>
        </div>
    </div>
</div>

{{-- ═══ TODAY — 4 STAT CARDS ═══ --}}
<div style="margin-bottom:2rem;">
    {{-- Day navigator --}}
    <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
        <h2 style="font-size:1.1rem; font-weight:700; color:#fff; margin:0;">
            {{ $isToday ? 'Today' : $viewDate->format('d M Y') }}
            @if(!$isToday) <span style="font-size:0.75rem; color:#F5C518; font-weight:400;">&nbsp;(viewing past day)</span> @endif
        </h2>
        <div style="display:flex; gap:0.4rem; align-items:center; margin-left:auto;">
            <a href="{{ route('dashboard', ['day' => $viewDate->copy()->subDay()->toDateString()]) }}"
               class="btn-dark" style="padding:0.3rem 0.6rem; font-size:0.75rem;">‹ Prev</a>
            <input type="date" id="dayPicker" value="{{ $viewDate->toDateString() }}" max="{{ now()->toDateString() }}"
                   style="font-size:0.75rem; padding:0.3rem 0.5rem; width:9rem;"
                   onchange="window.location='{{ route('dashboard') }}?day='+this.value">
            @if(!$isToday)
            <a href="{{ route('dashboard', ['day' => $viewDate->copy()->addDay()->toDateString()]) }}"
               class="btn-dark" style="padding:0.3rem 0.6rem; font-size:0.75rem;">Next ›</a>
            <a href="{{ route('dashboard') }}" class="btn-gold" style="padding:0.3rem 0.7rem; font-size:0.72rem;">Today</a>
            @else
            <span class="btn-dark" style="padding:0.3rem 0.6rem; font-size:0.75rem; opacity:0.4; cursor:default;">Next ›</span>
            @endif
        </div>
    </div>
    @php $todayClosing = $todayOpeningBalance + $todayReceipts - $todayPayments;
         $dayLabel = $isToday ? 'Today' : $viewDate->format('d M Y'); @endphp
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:0.875rem;">
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.4rem;">{{ $dayLabel }} opening</div>
            <div style="font-size:1.1rem; font-weight:700; color:#e0e0e0;">₹{{ number_format($todayOpeningBalance, 2) }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.4rem;">{{ $dayLabel }} received</div>
            <div style="font-size:1.1rem; font-weight:700; color:{{ $todayReceipts > 0 ? '#4ade80' : '#e0e0e0' }};">₹{{ number_format($todayReceipts, 2) }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.4rem;">{{ $dayLabel }} paid out</div>
            <div style="font-size:1.1rem; font-weight:700; color:{{ $todayPayments > 0 ? '#f87171' : '#e0e0e0' }};">₹{{ number_format($todayPayments, 2) }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.4rem;">{{ $dayLabel }} closing</div>
            <div style="font-size:1.1rem; font-weight:700; color:#F5C518;">₹{{ number_format($todayClosing, 2) }}</div>
        </div>
    </div>
</div>

{{-- ═══ TWO COLUMN: Waiting for approval | Today's movement ═══ --}}
<div style="display:grid; grid-template-columns:1fr 1fr; gap:2.5rem; margin-bottom:2.5rem;">

    {{-- LEFT: Waiting for approval --}}
    <div>
        <h3 style="font-size:1rem; font-weight:700; color:#fff; margin:0 0 0.25rem;">Waiting for approval</h3>
        <p style="font-size:0.75rem; color:#999; margin:0 0 1.25rem;">Only SV or an approver added in Settings can approve.</p>

        @forelse($pendingPayments as $payment)
        <div style="padding:0.875rem 0; border-bottom:1px solid #1f1f1f;">
            <div style="display:flex; gap:1rem; align-items:flex-start; justify-content:space-between;">
                <div style="flex:1; min-width:0;">
                    <div style="font-weight:600; color:#e0e0e0; font-size:0.875rem;">{{ $payment->payee }}</div>
                    <div style="font-size:0.72rem; color:#999; margin-top:0.2rem;">
                        {{ $payment->payment_date->format('d M y') }} &middot;
                        due ₹{{ number_format($payment->amount_due ?? $payment->amount_to_release, 2) }} &middot;
                        {{ $payment->requestedBy->name ?? '' }}
                    </div>
                    <div style="font-size:0.7rem; color:#888; margin-top:0.1rem;">Waiting for SV or approver</div>
                </div>
                <div style="text-align:right; flex-shrink:0;">
                    <div style="font-weight:700; color:#e0e0e0; font-size:0.875rem; margin-bottom:0.4rem;">₹{{ number_format($payment->amount_to_release, 2) }}</div>
                    @if(auth()->user()->isApprover())
                    <div style="display:flex; gap:0.4rem; justify-content:flex-end;">
                        <form method="POST" action="{{ route('payments.approve', $payment) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn-gold" style="font-size:0.72rem; padding:0.3rem 0.75rem;">Approve</button>
                        </form>
                        <button onclick="document.getElementById('rej-{{ $payment->id }}').classList.toggle('hidden')"
                                class="btn-red" style="font-size:0.72rem; padding:0.3rem 0.75rem;">Reject</button>
                    </div>
                    <div id="rej-{{ $payment->id }}" class="hidden" style="margin-top:0.5rem;">
                        <form method="POST" action="{{ route('payments.reject', $payment) }}" style="display:flex; gap:0.4rem;">
                            @csrf
                            <input type="text" name="rejection_reason" placeholder="Reason..." required style="font-size:0.75rem; padding:0.3rem 0.6rem;">
                            <button type="submit" class="btn-red" style="font-size:0.72rem; padding:0.3rem 0.6rem; white-space:nowrap;">Reject</button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div style="padding:2rem 0; text-align:center; font-size:0.85rem; color:#888;">No payments waiting for approval</div>
        @endforelse
    </div>

    {{-- RIGHT: Today's movement + Approved not paid --}}
    <div>
        <h3 style="font-size:1rem; font-weight:700; color:#fff; margin:0 0 1rem;">{{ $dayLabel }}'s movement</h3>

        @if($todayReceipts == 0 && $todayPayments == 0)
            <div style="font-size:0.85rem; color:#999; margin-bottom:1.5rem;">No money in or out {{ $isToday ? 'yet today' : 'on this day' }}.</div>
        @else
        <div style="display:flex; gap:2rem; margin-bottom:1.5rem;">
            @if($todayReceipts > 0)
            <div>
                <div style="font-size:0.7rem; color:#999;">In</div>
                <div style="font-weight:700; color:#4ade80; font-size:1rem;">₹{{ number_format($todayReceipts, 2) }}</div>
            </div>
            @endif
            @if($todayPayments > 0)
            <div>
                <div style="font-size:0.7rem; color:#999;">Out</div>
                <div style="font-weight:700; color:#f87171; font-size:1rem;">₹{{ number_format($todayPayments, 2) }}</div>
            </div>
            @endif
        </div>
        @endif

        <h4 style="font-size:0.875rem; font-weight:600; color:#ccc; margin:0 0 0.75rem;">Approved, not yet paid</h4>
        @if($approvedNotPaid->isEmpty())
            <div style="font-size:0.85rem; color:#888;">All approved payments are paid.</div>
        @else
        <table data-table data-page-size="10" style="font-size:0.78rem;">
            <thead>
                <tr>
                    <th style="background:transparent; padding:0.4rem 0.75rem 0.4rem 0; color:#555;">Pay to</th>
                    <th style="background:transparent; padding:0.4rem 0.75rem; color:#555;">Approved by</th>
                    <th style="background:transparent; padding:0.4rem 0 0.4rem 0.75rem; color:#555; text-align:right;">Amount</th>
                    <th style="background:transparent; padding:0.4rem 0 0.4rem 0.75rem; color:#555; text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
            @foreach($approvedNotPaid as $p)
            <tr>
                <td style="padding:0.5rem 0.75rem 0.5rem 0; border-bottom:1px solid #1a1a1a;">
                    <a href="{{ route('payments.show', $p) }}" style="color:#F5C518; text-decoration:none; font-weight:500;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">{{ $p->payee }}</a>
                </td>
                <td style="padding:0.5rem 0.75rem; color:#aaa; border-bottom:1px solid #1a1a1a;">{{ $p->approvedBy?->name ?? 'Imported' }}</td>
                <td style="padding:0.5rem 0 0.5rem 0.75rem; text-align:right; font-weight:600; color:#e0e0e0; border-bottom:1px solid #1a1a1a;">₹{{ number_format($p->amount_to_release, 2) }}</td>
                <td style="padding:0.5rem 0 0.5rem 0.75rem; text-align:center; border-bottom:1px solid #1a1a1a;"><a href="{{ route('payments.show', $p) }}" style="color:#F5C518; font-size:0.75rem;">View</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

{{-- ═══ LAST 14 DAYS TABLE ═══ --}}
<div style="margin-bottom:2.5rem;">
    <h3 style="font-size:1rem; font-weight:700; color:#fff; margin:0 0 0.4rem;">Last 14 days</h3>
    <p style="font-size:0.72rem; color:#999; margin:0 0 1rem;">Tap a day to open it.</p>

    <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; overflow:hidden;">
        <table data-table data-page-size="14">
            <thead>
                <tr>
                    <th>Date</th>
                    <th style="text-align:right;">Opening</th>
                    <th style="text-align:right;">Received</th>
                    <th style="text-align:right;">Paid</th>
                    <th style="text-align:right;">Closing</th>
                    <th style="text-align:right;">Entries</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
            @foreach($last14Days->reverse()->values() as $i => $day)
            @php $isToday = ($i === 0); @endphp
            <tr style="{{ $isToday ? 'background:#1f1a06;' : '' }} cursor:pointer;"
                onclick="window.location='{{ route('daily-tracker.index', ['from_date' => \Carbon\Carbon::today()->subDays($i)->toDateString(), 'to_date' => \Carbon\Carbon::today()->subDays($i)->toDateString()]) }}'">
                <td style="font-weight:600; color:{{ $isToday ? '#F5C518' : '#ccc' }};">{{ $day['date'] }}</td>
                <td style="text-align:right; color:#aaa;">{{ $day['opening'] > 0 ? '₹'.number_format($day['opening'],2) : '' }}</td>
                <td style="text-align:right; font-weight:500; color:{{ $day['received'] > 0 ? '#4ade80' : '#2a2a2a' }};">{{ $day['received'] > 0 ? '₹'.number_format($day['received'],2) : '' }}</td>
                <td style="text-align:right; font-weight:500; color:{{ $day['paid'] > 0 ? '#f87171' : '#2a2a2a' }};">{{ $day['paid'] > 0 ? '₹'.number_format($day['paid'],2) : '' }}</td>
                <td style="text-align:right; font-weight:600; color:{{ $isToday ? '#F5C518' : '#ccc' }};">{{ $day['closing'] > 0 ? '₹'.number_format($day['closing'],2) : '' }}</td>
                <td style="text-align:right; color:#888;">{{ $day['entries'] > 0 ? $day['entries'] : '' }}</td>
                <td style="text-align:center;"><a href="{{ route('daily-tracker.index', ['from_date' => \Carbon\Carbon::today()->subDays($i)->toDateString(), 'to_date' => \Carbon\Carbon::today()->subDays($i)->toDateString()]) }}" style="color:#F5C518; font-size:0.75rem;">View</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- ═══ THIS MONTH SO FAR ═══ --}}
<div>
    <h3 style="font-size:1rem; font-weight:700; color:#fff; margin:0 0 1rem;">This month so far</h3>
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:0.875rem;">
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.5rem;">Waiting for approval</div>
            <div style="font-size:1.5rem; font-weight:800; color:#F5C518; margin-bottom:0.25rem;">₹{{ number_format($pendingPayments->sum('amount_to_release'), 2) }}</div>
            <div style="font-size:0.72rem; color:#888;">{{ $pendingPayments->count() }} request{{ $pendingPayments->count() !== 1 ? 's' : '' }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.5rem;">Approved, to be paid</div>
            <div style="font-size:1.5rem; font-weight:800; color:#e0e0e0; margin-bottom:0.25rem;">₹{{ number_format($approvedNotPaid->sum('amount_to_release'), 2) }}</div>
            <div style="font-size:0.72rem; color:#888;">{{ $approvedNotPaid->count() }} payment{{ $approvedNotPaid->count() !== 1 ? 's' : '' }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.5rem;">Received this month</div>
            <div style="font-size:1.5rem; font-weight:800; color:#4ade80; margin-bottom:0.25rem;">₹{{ number_format($monthReceipts, 2) }}</div>
        </div>
        <div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1.25rem;">
            <div style="font-size:0.72rem; color:#999; margin-bottom:0.5rem;">Paid this month</div>
            <div style="font-size:1.5rem; font-weight:800; color:#f87171; margin-bottom:0.25rem;">₹{{ number_format($monthPayments, 2) }}</div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
new ApexCharts(document.getElementById('balanceHeroChart'), {
    chart: {
        type: 'area', height: 85,
        toolbar: { show: false },
        background: 'transparent',
        animations: { enabled: false },
        parentHeightOffset: 0
    },
    series: [{ name: 'Balance', data: @json($balanceChart->pluck('balance')) }],
    xaxis: {
        categories: @json($balanceChart->pluck('date')),
        labels: { show: false },
        axisBorder: { show: false },
        axisTicks: { show: false }
    },
    yaxis: { show: false },
    fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.0, stops: [0, 100] }
    },
    stroke: { curve: 'smooth', width: 2 },
    colors: ['#F5C518'],
    dataLabels: { enabled: false },
    grid: { show: false, padding: { left: 0, right: 0, top: 0, bottom: 0 } },
    tooltip: {
        theme: 'dark',
        y: { formatter: v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }
    },
    markers: {
        size: Array(59).fill(0).concat([5]),
        colors: ['#F5C518'],
        strokeColors: '#F5C518',
        strokeWidth: 0
    }
}).render();
</script>
@endpush
