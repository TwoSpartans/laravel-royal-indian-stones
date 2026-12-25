<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sample_order_id',
    'status',
    'amount',
    'currency',
    'razorpay_order_id',
    'razorpay_payment_id',
    'razorpay_signature',
    'payload',
    'verified_at',
])]
class SamplePaymentAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SampleOrder::class, 'sample_order_id');
    }
}
