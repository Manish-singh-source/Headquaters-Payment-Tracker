<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = [
        'name', 'account_number', 'ifsc_code', 'bank_name', 'branch',
        'opening_balance', 'opening_balance_date', 'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'opening_balance_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function payments() { return $this->hasMany(Payment::class); }
    public function receipts() { return $this->hasMany(Receipt::class); }
    public function adjustments() { return $this->hasMany(Adjustment::class); }
    public function bankStatements() { return $this->hasMany(BankStatement::class); }

    /** Balance as of today, using the shared opening/closing rules (see BalanceService). */
    public function getCurrentBalanceAttribute(): float
    {
        return (new \App\Services\BalanceService(collect([$this])))->closing(now());
    }
}
