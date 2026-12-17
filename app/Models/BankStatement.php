<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankStatement extends Model
{
    protected $fillable = [
        'bank_account_id', 'file_name', 'file_path',
        'statement_from', 'statement_to', 'uploaded_by',
    ];

    protected $casts = [
        'statement_from' => 'date',
        'statement_to' => 'date',
    ];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function uploadedBy() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function items() { return $this->hasMany(BankStatementItem::class); }
}
