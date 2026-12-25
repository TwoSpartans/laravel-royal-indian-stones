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
        return $this->hasMany(SampleOrderEvent::class)->latest()->latest('id');
    }

    public function money(string|float|null $amount): string
    {
        return $this->currency.' '.number_format((float) $amount, 2);
    }

    /**
     * Cancelled, refunded, and paid orders do not take another payment.
     */
    public function acceptsPayment(): bool
    {
        return $this->status !== SampleOrderStatus::Cancelled
            && in_array($this->payment_status, [SamplePaymentStatus::Pending, SamplePaymentStatus::Failed], true);
    }

    /**
     * The payment states an administrator can choose. Only Razorpay marks an order paid.
     *
     * @return list<SamplePaymentStatus>
     */
    public function paymentStatusChoices(): array
    {
        return match ($this->payment_status) {
            SamplePaymentStatus::Paid => [SamplePaymentStatus::Paid, SamplePaymentStatus::Refunded],
            SamplePaymentStatus::Refunded => [SamplePaymentStatus::Refunded],
            default => [SamplePaymentStatus::Pending, SamplePaymentStatus::Failed],
        };
    }

    /**
     * @return list<SampleOrderStatus>
     */
    public function statusChoices(): array
    {
        $unpaid = [SampleOrderStatus::PendingPayment, SampleOrderStatus::PaymentFailed];
        $hidden = in_array($this->payment_status, [SamplePaymentStatus::Paid, SamplePaymentStatus::Refunded], true)
            ? $unpaid
            : [SampleOrderStatus::Paid];

        return array_values(array_filter(
            SampleOrderStatus::cases(),
            fn (SampleOrderStatus $status): bool => $status === $this->status || ! in_array($status, $hidden, true),
        ));
    }

    /**
     * The delivery address as it is written on a label.
     *
     * @return list<string>
     */
    public function deliveryLines(): array
    {
        return array_values(array_filter([
            $this->customer_name,
            $this->company_name,
            $this->shipping_address_line_1,
            $this->shipping_address_line_2,
            trim($this->city.' '.$this->postal_code),
            $this->state,
            SampleCountry::query()->where('iso2', $this->country)->value('name') ?? $this->country,
        ], filled(...)));
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
