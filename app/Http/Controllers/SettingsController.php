<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function index()
    {
        $bankAccounts = BankAccount::all();
        $users = User::orderBy('role')->get();
        return view('settings.index', compact('bankAccounts', 'users'));
    }

    public function storeBankAccount(Request $request)
    {
        $request->validate([
            'name'                  => 'required|string|max:255',
            'bank_name'             => 'nullable|string|max:255',
            'account_number'        => 'nullable|string|max:50',
            'ifsc_code'             => 'nullable|string|max:20',
            'branch'                => 'nullable|string|max:255',
            'opening_balance'       => 'required|numeric',
            'opening_balance_date'  => 'required|date',
        ]);

        BankAccount::create($request->only([
            'name', 'bank_name', 'account_number', 'ifsc_code', 'branch',
            'opening_balance', 'opening_balance_date',
        ]));

        return back()->with('success', 'Bank account added.');
    }

    public function updateBankAccount(Request $request, BankAccount $bankAccount)
    {
        $request->validate([
            'name'                 => 'required|string|max:255',
            'opening_balance'      => 'required|numeric',
            'opening_balance_date' => 'required|date',
        ]);

        $bankAccount->update($request->only([
            'name', 'bank_name', 'account_number', 'ifsc_code', 'branch',
            'opening_balance', 'opening_balance_date', 'is_active',
        ]));

        return back()->with('success', 'Bank account updated.');
    }

    public function storeUser(Request $request)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,director,approver,accounts',
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        return back()->with('success', 'User created.');
    }

    public function updateUser(Request $request, User $user)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);

        if ($user->isSuperAdmin()) {
            abort_unless(Auth::user()->isSuperAdmin(), 403);
            $user->update(['role' => 'super_admin', 'is_active' => true]);
            return back()->with('success', 'Super Admin account is protected.');
        }

        $request->validate([
            'role'      => 'required|in:admin,director,approver,accounts',
            'is_active' => 'boolean',
        ]);

        $user->update(['role' => $request->role, 'is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'User updated.');
    }
}
