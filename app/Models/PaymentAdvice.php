<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAdvice extends Model
{
    protected $table = 'payment_advices';

    protected $fillable = [
        'advice_number', 'payment_id', 'pdf_path', 'generated_by',
        'generated_at', 'emailed', 'emailed_to', 'emailed_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'emailed_at' => 'datetime',
        'emailed' => 'boolean',
    ];

    public function payment() { return $this->belongsTo(Payment::class); }
    public function generatedBy() { return $this->belongsTo(User::class, 'generated_by'); }

    public static function generateNumber(): string
    {
        $last = static::orderByRaw("CAST(SUBSTRING(advice_number, 4) AS UNSIGNED) DESC")->first();
        $num = $last ? ((int) substr($last->advice_number, 3)) + 1 : 1;
        return 'PA-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }
}
