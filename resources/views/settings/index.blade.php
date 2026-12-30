@extends('layouts.app')
@section('title', 'Settings')
@section('page-title', 'Settings')
@section('breadcrumb', 'Manage bank accounts and system users')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

    {{-- Bank Accounts --}}
    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Add Bank Account</h3>
            <form method="POST" action="{{ route('settings.bank-accounts.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Account Label <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. HDFC Main Account"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" placeholder="HDFC, SBI, etc."
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Account Number</label>
                        <input type="text" name="account_number"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">IFSC Code</label>
                        <input type="text" name="ifsc_code"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Branch</label>
                        <input type="text" name="branch"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Opening Balance (₹) <span class="text-red-500">*</span></label>
                        <input type="number" name="opening_balance" required step="0.01" value="0"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Opening Balance Date <span class="text-red-500">*</span></label>
                        <input type="date" name="opening_balance_date" required value="{{ date('Y-m-d') }}"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Add Bank Account
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-800">Bank Accounts</h3>
            </div>
            <div class="divide-y divide-slate-50">
                @forelse($bankAccounts as $bank)
                <div style="padding:1rem 1.25rem; border-bottom:1px solid #1a1a1a;">
                    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:1rem;">
                        <div>
                            <div style="font-weight:600; color:#e0e0e0; font-size:0.875rem;">{{ $bank->name }}</div>
                            <div style="font-size:0.72rem; color:#666; margin-top:0.1rem;">
                                {{ $bank->bank_name }}
                                @if($bank->account_number) · {{ $bank->account_number }}@endif
                                @if($bank->ifsc_code) · {{ $bank->ifsc_code }}@endif
                            </div>
                            <div style="font-size:0.78rem; color:#F5C518; font-weight:600; margin-top:0.25rem;">
                                Current Balance: ₹{{ money($bank->current_balance) }}
                            </div>
                            <div style="font-size:0.68rem; color:#666; margin-top:0.1rem;">
                                Opening ₹{{ money($bank->opening_balance) }} as on {{ \Carbon\Carbon::parse($bank->opening_balance_date)->format('d M Y') }}
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:0.5rem; flex-shrink:0;">
                            <span style="font-size:0.68rem; padding:0.2rem 0.5rem; border-radius:9999px;
                                background:{{ $bank->is_active ? '#0a2a0a' : '#1a1a1a' }};
                                color:{{ $bank->is_active ? '#4ade80' : '#666' }};
                                border:1px solid {{ $bank->is_active ? '#14532d' : '#2a2a2a' }};">
                                {{ $bank->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <button onclick="toggleBankEdit({{ $bank->id }})" class="btn-dark" style="font-size:0.72rem; padding:0.25rem 0.65rem;">
                                Edit
                            </button>
                        </div>
                    </div>

                    {{-- Inline edit form --}}
                    <div id="bank-edit-{{ $bank->id }}" style="display:none; margin-top:1rem; padding-top:1rem; border-top:1px solid #222;">
                        <form method="POST" action="{{ route('settings.bank-accounts.update', $bank) }}">
                            @csrf @method('PUT')
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; margin-bottom:0.75rem;">
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Account Label</label>
                                    <input type="text" name="name" value="{{ $bank->name }}" required>
                                </div>
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Bank Name</label>
                                    <input type="text" name="bank_name" value="{{ $bank->bank_name }}">
                                </div>
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Opening Balance (₹) <span style="color:#f87171;">*</span></label>
                                    <input type="number" name="opening_balance" value="{{ $bank->opening_balance }}" required step="0.01">
                                </div>
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Opening Balance Date <span style="color:#f87171;">*</span></label>
                                    <input type="date" name="opening_balance_date" value="{{ \Carbon\Carbon::parse($bank->opening_balance_date)->format('Y-m-d') }}" required>
                                </div>
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">Account Number</label>
                                    <input type="text" name="account_number" value="{{ $bank->account_number }}">
                                </div>
                                <div>
                                    <label style="font-size:0.72rem; color:#999; display:block; margin-bottom:0.3rem;">IFSC Code</label>
                                    <input type="text" name="ifsc_code" value="{{ $bank->ifsc_code }}">
                                </div>
                            </div>
                            <div style="display:flex; gap:0.5rem;">
                                <button type="submit" class="btn-gold" style="font-size:0.75rem; padding:0.4rem 0.875rem;">Save Changes</button>
                                <button type="button" onclick="toggleBankEdit({{ $bank->id }})" class="btn-dark" style="font-size:0.75rem; padding:0.4rem 0.875rem;">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
                @empty
                <div style="padding:2rem; text-align:center; color:#555; font-size:0.85rem;">No bank accounts added yet</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Users --}}
    <div class="space-y-4">
        @if(auth()->user()->canManageUsers())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Add User</h3>
            <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required placeholder="Enter name..."
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required placeholder="user@iipl.com"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Role <span class="text-red-500">*</span></label>
                        <select name="role" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                            <option value="accounts">Accounts</option>
                            <option value="approver">Approver</option>
                            <option value="director">Director</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Password <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required placeholder="Minimum 8 characters"
                               class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition-colors">
                    Create User
                </button>
            </form>
        </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-800">System Users</h3>
            </div>
            <table data-table data-page-size="25" class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">User</th>
                        <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Role</th>
                        <th class="text-center px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($users as $user)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="font-medium text-slate-800">{{ $user->name }}</div>
                            <div class="text-xs text-slate-400">{{ $user->email }}</div>
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if($user->isSuperAdmin())
                                <span class="inline-flex px-2 py-0.5 bg-yellow-100 text-yellow-700 text-xs rounded-full font-semibold">Super Admin</span>
                            @elseif(! auth()->user()->canManageUsers())
                                <span class="text-xs">{{ ucfirst($user->role) }}</span>
                            @else
                                <form method="POST" action="{{ route('settings.users.update', $user) }}">
                                    @csrf @method('PUT')
                                    <select name="role" onchange="this.form.submit()"
                                            class="text-xs border border-slate-200 rounded-lg px-2 py-1 focus:outline-none focus:ring-1 focus:ring-indigo-300">
                                        @foreach(['admin','director','approver','accounts'] as $role)
                                            <option value="{{ $role }}" {{ $user->role === $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="is_active" value="{{ $user->is_active ? 1 : 0 }}">
                                </form>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span class="inline-flex px-2 py-0.5 {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }} text-xs rounded-full font-medium">
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleBankEdit(id) {
    const el = document.getElementById('bank-edit-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
@endpush

@endsection
