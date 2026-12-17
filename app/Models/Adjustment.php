<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjustment extends Model
{
    protected $fillable = [
        'adjustment_date', 'type', 'amount', 'description', 'bank_account_id', 'created_by',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
