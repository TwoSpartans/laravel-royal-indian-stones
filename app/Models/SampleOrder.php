<?php

namespace App\Models;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'reference',
    'checkout_token',
    'status',
    'payment_status',
    'customer_name',
    'company_name',
    'email',
    'phone_country_code',
    'phone',
    'country',
    'shipping_address_line_1',
    'shipping_address_line_2',
    'city',
    'state',
    'postal_code',
    'billing_same_as_shipping',
    'billing_name',
    'billing_address_line_1',
    'billing_address_line_2',
    'billing_city',
    'billing_state',
    'billing_postal_code',
    'billing_country',
    'instructions',
    'currency',
    'subtotal',
    'shipping_amount',
    'total',
    'pricing_snapshot',
    'razorpay_order_id',
    'razorpay_payment_id',
    'tracking_carrier',
    'tracking_number',
    'tracking_url',
    'paid_at',
    'shipped_at',
])]
class SampleOrder extends Model
{
    protected function casts(): array
    {
        return [
            'status' => SampleOrderStatus::class,
            'payment_status' => SamplePaymentStatus::class,
            'billing_same_as_shipping' => 'boolean',
            'subtotal' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'pricing_snapshot' => 'array',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SampleOrderItem::class);
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(SamplePaymentAttempt::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SampleOrderEvent::class)->latest();
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
