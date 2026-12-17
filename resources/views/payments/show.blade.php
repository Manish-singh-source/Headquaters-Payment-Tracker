@extends('layouts.app')
@section('title', 'Payment ' . $payment->payment_number)
@section('page-title', $payment->payment_number)
@section('breadcrumb', 'Payments / ' . $payment->payment_number)

@section('header-actions')
    @if($payment->status === 'paid')
        <a href="{{ route('payments.advice', $payment) }}" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            {{ $payment->payment_advice_generated ? 'Download Advice' : 'Generate Advice' }}
        </a>
    @endif
@endsection

@section('content')
<div class="max-w-3xl mx-auto space-y-5">

    {{-- Payment Info --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-base font-semibold text-slate-800">Payment Details</h2>
            <span class="inline-flex px-3 py-1.5 rounded-full text-xs font-semibold {{ $payment->status_badge }}">
                {{ ucfirst($payment->status) }}
            </span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-5">
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Payment Number</div>
                <div class="text-sm font-mono font-medium text-slate-700">{{ $payment->payment_number }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Payment Date</div>
                <div class="text-sm text-slate-700">{{ $payment->payment_date->format('d M Y') }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Payee</div>
                <div class="text-sm font-semibold text-slate-800">{{ $payment->payee }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Amount Due</div>
                <div class="text-sm text-slate-700">₹{{ number_format($payment->amount_due, 2) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Amount to Release</div>
                <div class="text-lg font-bold text-indigo-700">₹{{ number_format($payment->amount_to_release, 2) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 mb-0.5">Bank Account</div>
                <div class="text-sm text-slate-700">{{ $payment->bankAccount?->name ?? '—' }}</div>
            </div>
            @if($payment->description)
            <div class="col-span-2 md:col-span-3">
                <div class="text-xs text-slate-400 mb-0.5">Description</div>
                <div class="text-sm text-slate-700">{{ $payment->description }}</div>
            </div>
            @endif
            @if($payment->remarks)
            <div class="col-span-2 md:col-span-3">
                <div class="text-xs text-slate-400 mb-0.5">Remarks</div>
                <div class="text-sm text-slate-700">{{ $payment->remarks }}</div>
            </div>
            @endif
        </div>
    </div>

    {{-- Timeline --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-semibold text-slate-800 mb-5">Approval Timeline</h2>
        <div class="space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center shrink-0 mt-0.5">
                    <div class="w-2 h-2 bg-indigo-600 rounded-full"></div>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-700">Requested by {{ $payment->requestedBy?->name }}</div>
                    <div class="text-xs text-slate-400">{{ $payment->created_at->format('d M Y, h:i A') }}</div>
                </div>
            </div>
            @if($payment->approved_at)
            <div class="flex items-start gap-3">
                <div class="w-7 h-7 {{ $payment->status === 'rejected' ? 'bg-red-100' : 'bg-green-100' }} rounded-full flex items-center justify-center shrink-0 mt-0.5">
                    <div class="w-2 h-2 {{ $payment->status === 'rejected' ? 'bg-red-600' : 'bg-green-600' }} rounded-full"></div>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-700">
                        {{ $payment->status === 'rejected' ? 'Rejected' : 'Approved' }} by {{ $payment->approvedBy?->name }}
                    </div>
                    <div class="text-xs text-slate-400">{{ $payment->approved_at->format('d M Y, h:i A') }}</div>
                    @if($payment->rejection_reason)
                        <div class="text-xs text-red-600 mt-0.5">Reason: {{ $payment->rejection_reason }}</div>
                    @endif
                </div>
            </div>
            @endif
            @if($payment->paid_at)
            <div class="flex items-start gap-3">
                <div class="w-7 h-7 bg-emerald-100 rounded-full flex items-center justify-center shrink-0 mt-0.5">
                    <div class="w-2 h-2 bg-emerald-600 rounded-full"></div>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-700">Paid by {{ $payment->paidBy?->name }}</div>
                    <div class="text-xs text-slate-400">{{ $payment->paid_at->format('d M Y, h:i A') }}</div>
                    @if($payment->utr_number)
                        <div class="text-xs text-slate-600 mt-0.5">UTR: <span class="font-mono font-semibold">{{ $payment->utr_number }}</span></div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Actions --}}
    @if($payment->status === 'pending' && auth()->user()->isApprover())
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-semibold text-slate-800 mb-4">Take Action</h2>
        <div class="flex gap-3">
            <form method="POST" action="{{ route('payments.approve', $payment) }}" class="inline">
                @csrf
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">Approve Payment</button>
            </form>
            <button onclick="document.getElementById('reject-form').classList.toggle('hidden')"
                    class="bg-red-100 hover:bg-red-200 text-red-700 px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">Reject</button>
        </div>
        <form id="reject-form" method="POST" action="{{ route('payments.reject', $payment) }}" class="hidden mt-4">
            @csrf
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Rejection Reason <span class="text-red-500">*</span></label>
            <textarea name="rejection_reason" rows="2" required placeholder="State reason for rejection..."
                      class="w-full border border-red-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-300 resize-none mb-3"></textarea>
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">Confirm Rejection</button>
        </form>
    </div>
    @endif

    @if($payment->status === 'approved')
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-semibold text-slate-800 mb-4">Mark as Paid</h2>
        <form method="POST" action="{{ route('payments.mark-paid', $payment) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">UTR Number <span class="text-red-500">*</span></label>
                    <input type="text" name="utr_number" required placeholder="Enter UTR/reference number..."
                           class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bank Account <span class="text-red-500">*</span></label>
                    <select name="bank_account_id" required
                            class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        @foreach(\App\Models\BankAccount::where('is_active',true)->get() as $bank)
                            <option value="{{ $bank->id }}" {{ $payment->bank_account_id == $bank->id ? 'selected' : '' }}>
                                {{ $bank->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">Mark as Paid</button>
        </form>
    </div>
    @endif
</div>
@endsection
