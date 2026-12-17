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

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isDirector(): bool { return $this->role === 'director'; }
    public function isApprover(): bool { return in_array($this->role, ['director', 'approver', 'admin']); }
    public function isAccounts(): bool { return $this->role === 'accounts'; }

    public function requestedPayments() { return $this->hasMany(Payment::class, 'requested_by'); }
    public function approvedPayments() { return $this->hasMany(Payment::class, 'approved_by'); }
    public function createdReceipts() { return $this->hasMany(Receipt::class, 'created_by'); }
}
