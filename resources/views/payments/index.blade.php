@extends('layouts.app')
@section('title', 'Payments')
@section('page-title', 'Payments')
@section('breadcrumb', 'Manage payment requests and approvals')

@section('header-actions')
    <a href="{{ route('payments.export', request()->query()) }}" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        Export Excel
    </a>
    @if(auth()->user()->canManagePayments())
    <button onclick="document.getElementById('bulkModal').style.display='flex'" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        Bulk Upload
    </button>
    <a href="{{ route('payments.create') }}" class="btn-gold" style="font-size:0.75rem; padding:0.4rem 0.875rem;">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
        New Request
    </a>
    @endif
@endsection

@section('content')

{{-- Bulk Upload Modal --}}
<div id="bulkModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:200; align-items:center; justify-content:center;">
    <div style="background:#1a1a1a; border:1px solid #2e2e2e; border-radius:1rem; padding:1.75rem; width:100%; max-width:500px; position:relative;">
        <button onclick="document.getElementById('bulkModal').style.display='none'"
                style="position:absolute; top:1rem; right:1rem; background:none; border:none; color:#666; cursor:pointer; font-size:1.25rem; line-height:1;">&times;</button>
        <h3 style="color:#e0e0e0; font-size:1rem; font-weight:700; margin:0 0 0.5rem;">Bulk Upload Payments</h3>
        <p style="color:#999; font-size:0.78rem; margin:0 0 1.25rem;">
            Upload an Excel or CSV file. Uploaded payments are set to <strong style="color:#F5C518;">Pending</strong> for approval, unless you tick <em>historical</em> below.
            <a href="{{ route('bulk.payments-sample') }}" style="color:#F5C518; text-decoration:none;">Download sample file →</a>
        </p>
        <form method="POST" action="{{ route('bulk.upload-payments') }}" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.4rem;">Bank Account <span style="color:#f87171;">*</span> <span style="color:#666;">(used for rows with no Bank column value)</span></label>
                <select name="bank_account_id" required>
                    <option value="">Select bank account...</option>
                    @foreach(\App\Models\BankAccount::where('is_active',true)->get() as $bank)
                        <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->isApprover())
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.78rem; color:#e0e0e0; display:flex; gap:0.5rem; align-items:flex-start; cursor:pointer;">
                    <input type="checkbox" name="mark_paid" value="1" style="margin-top:0.2rem;">
                    <span>Historical data (April till now): import as <strong style="color:#F5C518;">Paid</strong> on the row's date
                        <span style="display:block; font-size:0.68rem; color:#777;">Counts in balances immediately. Rows dated before the bank's opening balance date are skipped.</span></span>
                </label>
            </div>
            @endif
            <div style="margin-bottom:1.25rem;">
                <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.4rem;">File (Excel / CSV) <span style="color:#f87171;">*</span></label>
                <input type="file" name="bulk_file" required accept=".xlsx,.xls,.csv"
                       style="font-size:0.8rem; color:#ccc;">
                <div style="font-size:0.68rem; color:#666; margin-top:0.4rem;">Columns: Date · Payee Name · Amount Due · Amount to Release · Remarks · Bank (optional: bank name or account no.)</div>
            </div>
            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn-gold" style="flex:1; justify-content:center;">Upload & Create</button>
                <button type="button" onclick="document.getElementById('bulkModal').style.display='none'" class="btn-dark" style="flex:1; justify-content:center;">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Filters --}}
<div style="background:#161616; border:1px solid #222; border-radius:0.75rem; padding:1rem 1.25rem; margin-bottom:1.25rem;">
    <form method="GET" style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:flex-end;">
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Payee or number..." style="width:12rem;">
        </div>
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Status</label>
            <select name="status">
                <option value="">All Status</option>
                <option value="pending"  {{ request('status')=='pending'  ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status')=='approved' ? 'selected' : '' }}>Approved</option>
                <option value="paid"     {{ request('status')=='paid'     ? 'selected' : '' }}>Paid</option>
                <option value="rejected" {{ request('status')=='rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
        </div>
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">From</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}">
        </div>
        <div>
            <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">To</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}">
        </div>
        <button type="submit" class="btn-gold" style="padding:0.5rem 1rem;">Filter</button>
        <a href="{{ route('payments.index') }}" class="btn-dark" style="padding:0.5rem 1rem;">Reset</a>
    </form>
</div>

{{-- Table --}}
<div style="background:#161616; border:1px solid #222; border-radius:0.75rem; overflow:hidden;">
    <table data-table data-page-size="20">
        <thead>
            <tr>
                <th>Payment #</th>
                <th>Date</th>
                <th>Payee</th>
                <th style="text-align:right;">Amount Due</th>
                <th style="text-align:right;">To Release</th>
                <th style="text-align:center;">Status</th>
                <th>Requested By</th>
                <th style="text-align:center;">Advice</th>
                <th style="text-align:center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $payment)
            <tr>
                <td style="font-family:monospace; font-size:0.78rem; color:#888;">{{ $payment->payment_number }}</td>
                <td style="color:#aaa; white-space:nowrap;">{{ $payment->payment_date->format('d M Y') }}</td>
                <td>
                    <div style="font-weight:600; color:#e0e0e0;">{{ $payment->payee }}</div>
                    @if($payment->remarks)
                        <div style="font-size:0.72rem; color:#666; max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $payment->remarks }}</div>
                    @endif
                </td>
                <td style="text-align:right; color:#aaa;">₹{{ money($payment->amount_due) }}</td>
                <td style="text-align:right; font-weight:700; color:#e0e0e0;">₹{{ money($payment->amount_to_release) }}</td>
                <td style="text-align:center;">
                    <span class="chip
                        @if($payment->status==='pending') chip-pending
                        @elseif($payment->status==='approved') chip-approved
                        @elseif($payment->status==='paid') chip-paid
                        @else chip-rejected @endif">
                        {{ ucfirst($payment->status) }}
                    </span>
                    @if($payment->status === 'rejected')
                        <div style="font-size:0.7rem; color:#fca5a5; margin-top:0.35rem; max-width:200px; margin-left:auto; margin-right:auto; text-align:left;" title="{{ $payment->rejection_reason }}">
                            {{ \Illuminate\Support\Str::limit($payment->rejection_reason, 70) }}
                            <div style="color:#777; margin-top:0.1rem;">— {{ $payment->rejectedBy?->name }}@if($payment->rejected_at), {{ $payment->rejected_at->format('d M') }}@endif</div>
                        </div>
                    @elseif($payment->status === 'pending' && $payment->resubmitted_at)
                        <div style="font-size:0.68rem; color:#F5C518; margin-top:0.3rem;">Resubmitted {{ $payment->resubmitted_at->format('d M') }}</div>
                    @endif
                </td>
                <td style="font-size:0.78rem; color:#888;">{{ $payment->requestedBy?->name }}</td>
                {{-- Payment Advice --}}
                <td style="text-align:center;">
                    @if($payment->status === 'paid')
                        <a href="{{ route('payments.advice', $payment) }}"
                           title="{{ $payment->payment_advice_generated ? 'Download Advice' : 'Generate Advice' }}"
                           style="display:inline-flex; align-items:center; gap:0.3rem; color:{{ $payment->payment_advice_generated ? '#4ade80' : '#F5C518' }}; font-size:0.72rem; text-decoration:none; white-space:nowrap;">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            {{ $payment->payment_advice_generated ? 'PDF' : 'Generate' }}
                        </a>
                    @else
                        <span style="color:#333; font-size:0.72rem;">—</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <div style="display:flex; gap:0.4rem; justify-content:center; align-items:center; flex-wrap:wrap;">

                        {{-- Edit / Delete are available while a request is pending. --}}
                        @if($payment->status === 'pending' && auth()->user()->canManagePayments())
                            <a href="{{ route('payments.edit', $payment) }}" class="btn-dark" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Edit</a>
                            <form method="POST" action="{{ route('payments.destroy', $payment) }}" style="margin:0;" onsubmit="return confirm('Delete this pending payment?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-red" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Delete</button>
                            </form>
                        @endif

                        {{-- Rejected: correct and send back for approval --}}
                        @if($payment->status === 'rejected' && auth()->user()->canManagePayments())
                            <a href="{{ route('payments.edit', $payment) }}" class="btn-gold" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Correct &amp; resubmit</a>
                        @endif
                        @if($payment->status === 'rejected' && !$payment->dismissed_at && (auth()->user()->canManagePayments() || auth()->user()->isApprover()))
                            <form method="POST" action="{{ route('payments.dismiss', $payment) }}" style="margin:0;" onsubmit="return confirm('Dismiss this rejected payment without resubmitting?')">@csrf<button type="submit" class="btn-dark" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Dismiss</button></form>
                        @endif

                        {{-- Approve / Reject for approvers on pending payments --}}
                        @if($payment->status === 'pending' && auth()->user()->isApprover())
                            <form method="POST" action="{{ route('payments.approve', $payment) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn-gold" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Approve</button>
                            </form>
                            <button onclick="toggleReject({{ $payment->id }})" class="btn-red" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Reject</button>
                        @endif

                        {{-- Mark Paid for approved payments --}}
                        @if($payment->status === 'approved' && auth()->user()->canManagePayments())
                            <button onclick="togglePaid({{ $payment->id }})" class="btn-green" style="font-size:0.68rem; padding:0.25rem 0.6rem;">Mark Paid</button>
                        @endif

                        {{-- View link always --}}
                        <a href="{{ route('payments.show', $payment) }}" style="color:#F5C518; font-size:0.72rem; text-decoration:none; white-space:nowrap;">
                            View →
                        </a>
                    </div>

                    {{-- Reject inline form --}}
                    @if($payment->status === 'pending' && auth()->user()->isApprover())
                    <div id="rej-{{ $payment->id }}" style="display:none; margin-top:0.5rem;">
                        <form method="POST" action="{{ route('payments.reject', $payment) }}" style="display:flex; gap:0.4rem;">
                            @csrf
                            <input type="text" name="rejection_reason" placeholder="Reason..." required style="font-size:0.72rem; padding:0.25rem 0.5rem; width:9rem;">
                            <button type="submit" class="btn-red" style="font-size:0.68rem; padding:0.25rem 0.5rem; white-space:nowrap;">Confirm</button>
                        </form>
                    </div>
                    @endif

                    {{-- Mark Paid inline form --}}
                    @if($payment->status === 'approved')
                    <div id="paid-{{ $payment->id }}" style="display:none; margin-top:0.5rem;">
                        <form method="POST" action="{{ route('payments.mark-paid', $payment) }}" style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                            @csrf
                            @php $banks = \App\Models\BankAccount::where('is_active', true)->get(); @endphp
                            <select name="bank_account_id" style="font-size:0.72rem; padding:0.25rem 0.5rem;">
                                @foreach($banks as $bank)
                                    <option value="{{ $bank->id }}" {{ $payment->bank_account_id == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="utr_number" placeholder="UTR Number" style="font-size:0.72rem; padding:0.25rem 0.5rem; width:9rem;">
                            <input type="number" name="amount_paid" value="{{ $payment->amount_to_release }}" step="0.01" placeholder="Amount paid" style="font-size:0.72rem; padding:0.25rem 0.5rem; width:7rem;">
                            <button type="submit" class="btn-green" style="font-size:0.68rem; padding:0.25rem 0.5rem; white-space:nowrap;">Confirm</button>
                        </form>
                    </div>
                    @endif

                </td>
            </tr>
            @empty
            <tr><td colspan="9" style="padding:3rem; text-align:center; color:#555; font-size:0.85rem;">No payments found</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($payments->hasPages())
    <div style="padding:1rem 1.25rem; border-top:1px solid #1f1f1f;">
        {{ $payments->links() }}
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
function toggleReject(id) {
    const el = document.getElementById('rej-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function togglePaid(id) {
    const el = document.getElementById('paid-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
// Close modal on outside click
document.getElementById('bulkModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
</script>
@endpush
