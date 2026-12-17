<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    protected $fillable = [
        'receipt_number', 'receipt_date', 'debtor', 'amount',
        'reference_number', 'remarks', 'bank_account_id', 'created_by', 'is_reconciled',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
        'is_reconciled' => 'boolean',
    ];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    public static function generateNumber(): string
    {
        $last = static::orderByRaw("CAST(SUBSTRING(receipt_number, 5) AS UNSIGNED) DESC")->first();
        $num = $last ? ((int) substr($last->receipt_number, 4)) + 1 : 1;
        return 'REC-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }
}
