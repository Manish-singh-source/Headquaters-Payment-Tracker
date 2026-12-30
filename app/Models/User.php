<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** System-wide super administrator. Decided by role only: names can be edited by the user. */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool { return $this->isSuperAdmin() || $this->role === 'admin'; }
    public function isDirector(): bool { return $this->isSuperAdmin() || $this->role === 'director'; }
    public function isApprover(): bool { return $this->isSuperAdmin() || in_array($this->role, ['director', 'approver', 'admin'], true); }
    public function isAccounts(): bool { return $this->isSuperAdmin() || $this->role === 'accounts'; }

    public function canAccess(string $area): bool
    {
        // Accounts see everything admin sees; approve/reject stays with isApprover().
        if ($this->isSuperAdmin() || in_array($this->role, ['admin', 'accounts'], true)) return true;

        return match ($area) {
            'dashboard', 'payments', 'daily-tracker', 'reports' => in_array($this->role, ['director', 'approver'], true),
            'receipts', 'bank-reconciliation' => $this->role === 'director',
            'settings' => false,
            default => false,
        };
    }

    /** Bank balances, opening/closing and ledgers are visible to every role. */
    public function canViewBalances(): bool
    {
        return true;
    }

    /** Accounts can view users but not change them: otherwise they could give themselves an approving role. */
    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->role !== 'accounts';
    }

    public function canManagePayments(): bool
    {
        return $this->isSuperAdmin() || in_array($this->role, ['admin', 'director', 'accounts'], true);
    }

    public function canManageReceipts(): bool
    {
        return $this->isSuperAdmin() || in_array($this->role, ['admin', 'director', 'accounts'], true);
    }

    public function requestedPayments() { return $this->hasMany(Payment::class, 'requested_by'); }
    public function approvedPayments() { return $this->hasMany(Payment::class, 'approved_by'); }
    public function createdReceipts() { return $this->hasMany(Receipt::class, 'created_by'); }
}
