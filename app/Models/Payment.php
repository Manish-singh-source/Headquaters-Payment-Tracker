<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'payment_number', 'payment_date', 'payee', 'description',
        'invoices', 'invoice_number', 'invoice_date', 'invoice_amount', 'dn_number', 'po_number', 'additional_info',
        'amount_due', 'amount_to_release', 'remarks', 'status',
        'bank_account_id', 'requested_by', 'approved_by', 'paid_by',
        'approved_at', 'paid_at', 'utr_number', 'rejection_reason',
        'rejected_by', 'rejected_at', 'resubmitted_at', 'dismissed_at',
        'payment_advice_generated',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'invoices' => 'array',
        'invoice_date' => 'date',
        'invoice_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'rejected_at' => 'datetime',
        'resubmitted_at' => 'datetime',
        'dismissed_at' => 'datetime',
        'amount_due' => 'decimal:2',
        'amount_to_release' => 'decimal:2',
        'payment_advice_generated' => 'boolean',
    ];

    /** Invoice rows to display; advices saved before multiple invoices have only the single fields. */
    public function invoiceLines(): array
    {
        if ($this->invoices) {
            return $this->invoices;
        }
        if (! $this->invoice_number && ! $this->invoice_amount) {
            return [];
        }
        return [[
            'number' => $this->invoice_number,
            'amount' => $this->invoice_amount,
        ]];
    }

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function requestedBy() { return $this->belongsTo(User::class, 'requested_by'); }
    public function approvedBy() { return $this->belongsTo(User::class, 'approved_by'); }
    public function rejectedBy() { return $this->belongsTo(User::class, 'rejected_by'); }
    public function paidBy() { return $this->belongsTo(User::class, 'paid_by'); }
    public function paymentAdvice() { return $this->hasOne(PaymentAdvice::class); }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending'  => 'bg-yellow-100 text-yellow-800',
            'approved' => 'bg-blue-100 text-blue-800',
            'paid'     => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            default    => 'bg-gray-100 text-gray-800',
        };
    }

    public static function generateNumber(): string
    {
        $last = static::orderByRaw("CAST(SUBSTRING(payment_number, 5) AS UNSIGNED) DESC")->first();
        $num = $last ? ((int) substr($last->payment_number, 4)) + 1 : 1;
        return 'PAY-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }
}
