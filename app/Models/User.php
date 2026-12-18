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

    /** SV Director is the system-wide super administrator. */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin'
            || strcasecmp(trim((string) $this->name), 'SV Director') === 0;
    }

    public function isAdmin(): bool { return $this->isSuperAdmin() || $this->role === 'admin'; }
    public function isDirector(): bool { return $this->isSuperAdmin() || $this->role === 'director'; }
    public function isApprover(): bool { return $this->isSuperAdmin() || in_array($this->role, ['director', 'approver', 'admin'], true); }
    public function isAccounts(): bool { return $this->isSuperAdmin() || $this->role === 'accounts'; }

    public function canAccess(string $area): bool
    {
        if ($this->isSuperAdmin() || $this->role === 'admin') return true;

        return match ($area) {
            'dashboard', 'daily-tracker', 'payments', 'reports' => in_array($this->role, ['director', 'approver', 'accounts'], true),
            'receipts', 'bank-reconciliation' => in_array($this->role, ['director', 'accounts'], true),
            'settings' => false,
            default => false,
        };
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
