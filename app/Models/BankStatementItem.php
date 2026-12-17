<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankStatementItem extends Model
{
    protected $fillable = [
        'bank_statement_id', 'transaction_date', 'narration',
        'debit', 'credit', 'balance', 'matched_type', 'matched_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function bankStatement() { return $this->belongsTo(BankStatement::class); }
}
