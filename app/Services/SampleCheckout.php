<?php

namespace App\Services;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Models\SampleOrder;
use App\Models\SampleOrderEvent;
use App\Models\SamplePaymentAttempt;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SampleCheckout
{
    public function __construct(
        private SampleCartService $carts,
        private SamplePricing $pricing,
        private ReferenceGenerator $references,
        private RazorpayGateway $razorpay,
        private SampleOrderMailer $mailer,
    ) {}

    /**
     * Save the order, or update it when this checkout already has an unpaid one.
     *
     * @param  array<string, mixed>  $details
     */
    public function place(Request $request, array $details, string $checkoutToken): SampleOrder
    {
        $cart = $this->carts->cart($request);
        $quote = $this->pricing->quote($cart->load('items'));
        if ($quote['unavailable'] !== []) {
            throw ValidationException::withMessages(['cart' => 'Some samples are no longer available. Remove them to continue.']);
        }
        if ($quote['lines'] === [] || $quote['total'] <= 0) {
            throw ValidationException::withMessages(['cart' => 'Choose at least one sample to continue.']);
        }
        $values = $this->orderValues($details, $quote);

        try {
            $order = DB::transaction(function () use ($values, $quote, $checkoutToken): SampleOrder {
                $existing = SampleOrder::query()->where('checkout_token', $checkoutToken)->lockForUpdate()->first();

                return $existing instanceof SampleOrder
                    ? $this->updateUnpaid($existing, $values, $quote)
                    : $this->create($values, $quote, $checkoutToken);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Another request with the same checkout saved the order first.
            $order = SampleOrder::query()->where('checkout_token', $checkoutToken)->first() ?? throw $exception;
        }

        if ($order->wasRecentlyCreated) {
            $this->mailer->received($order->load('items'));
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $quote
     */
    private function create(array $values, array $quote, string $checkoutToken): SampleOrder
    {
        $order = SampleOrder::query()->create([
            ...$values,
            'reference' => $this->references->next('SMP'),
            'checkout_token' => $checkoutToken,
            'status' => SampleOrderStatus::PendingPayment,
            'payment_status' => SamplePaymentStatus::Pending,
        ]);
        $this->saveItems($order, $quote);
        $order->events()->create([
            'status' => SampleOrderStatus::PendingPayment->value,
            'note' => 'Sample order created and awaiting payment.',
        ]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $quote
     */
    private function updateUnpaid(SampleOrder $order, array $values, array $quote): SampleOrder
    {
        if (! $order->acceptsPayment()) {
            return $order;
        }

        $order->fill($values);
        if (! $order->isDirty()) {
            return $order;
        }

        $samplesChanged = $order->isDirty('pricing_snapshot');
        $order->fill(['status' => SampleOrderStatus::PendingPayment, 'payment_status' => SamplePaymentStatus::Pending])->save();
        if ($samplesChanged) {
            $order->items()->delete();
            $this->saveItems($order, $quote);
        }
        $order->events()->create([
            'status' => $order->status->value,
            'note' => $samplesChanged
                ? 'The customer changed the samples before paying. New total '.$order->money($order->total).'.'
                : 'The customer changed the contact or address details before paying.',
        ]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $quote
     */
    private function saveItems(SampleOrder $order, array $quote): void
    {
        foreach ($quote['lines'] as $line) {
            $order->items()->create([
                'product_id' => $line['product_id'],
                'kind' => $line['kind'],
                'product_name' => $line['name'],
                'product_slug' => $line['slug'],
                'category_name' => $line['category'],
                'image_path' => $line['image'],
                'finish' => $line['finish'],
                'sample_dimensions' => $line['sample_dimensions'],
                'size_grade_name' => $line['grade_name'],
                'size_range_label' => $line['range_label'],
                'quantity' => $line['quantity'],
                'weight_kg' => $line['weight_kg'],
                'pricing_group' => $line['pricing_group'],
                'specification_snapshot' => $line,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private function orderValues(array $details, array $quote): array
    {
        $country = strtoupper((string) $details['country']);
        $sameBilling = filter_var($details['billing_same_as_shipping'] ?? true, FILTER_VALIDATE_BOOL);
        $shipping = [
            'customer_name' => $details['customer_name'],
            'shipping_address_line_1' => $details['shipping_address_line_1'],
            'shipping_address_line_2' => $details['shipping_address_line_2'] ?? null,
            'city' => $details['city'],
            'state' => $details['state'] ?? null,
            'postal_code' => (string) ($details['postal_code'] ?? ''),
            'country' => $country,
        ];

        return [
            ...$shipping,
            'company_name' => $details['company_name'] ?? null,
            'email' => $details['email'],
            'phone_country_code' => '+'.ltrim((string) $details['phone_country_code'], '+'),
            'phone' => $details['phone'],
            'billing_same_as_shipping' => $sameBilling,
            'billing_name' => $sameBilling ? $shipping['customer_name'] : $details['billing_name'],
            'billing_address_line_1' => $sameBilling ? $shipping['shipping_address_line_1'] : $details['billing_address_line_1'],
            'billing_address_line_2' => $sameBilling ? $shipping['shipping_address_line_2'] : ($details['billing_address_line_2'] ?? null),
            'billing_city' => $sameBilling ? $shipping['city'] : $details['billing_city'],
            'billing_state' => $sameBilling ? $shipping['state'] : ($details['billing_state'] ?? null),
            'billing_postal_code' => $sameBilling ? $shipping['postal_code'] : (string) ($details['billing_postal_code'] ?? ''),
            'billing_country' => $sameBilling ? $country : strtoupper((string) $details['billing_country']),
            'instructions' => $details['instructions'] ?? null,
            'currency' => $quote['currency'],
            'subtotal' => $quote['subtotal'],
            'shipping_amount' => $quote['shipping'],
            'total' => $quote['total'],
            'pricing_snapshot' => $quote,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function startPayment(SampleOrder $order): array
    {
        if ($order->payment_status === SamplePaymentStatus::Paid) {
            throw ValidationException::withMessages(['payment' => 'This sample order is already paid.']);
        }
        if (! $order->acceptsPayment()) {
            throw ValidationException::withMessages(['payment' => 'This sample order is closed and cannot be paid.']);
        }
        if (! $this->razorpay->isConfigured()) {
            throw ValidationException::withMessages(['payment' => 'Online payment is temporarily unavailable.']);
        }

        $razorpayOrder = $this->openRazorpayOrder($order);
        if ($razorpayOrder === null) {
            $razorpayOrder = $this->razorpay->createOrder($order->reference, (float) $order->total, $order->currency);
            SamplePaymentAttempt::query()->create([
                'sample_order_id' => $order->id,
                'status' => 'created',
                'amount' => $order->total,
                'currency' => $order->currency,
                'razorpay_order_id' => $razorpayOrder['id'],
                'payload' => $razorpayOrder,
            ]);
            $order->forceFill(['razorpay_order_id' => $razorpayOrder['id']])->save();
        }

        return [
            'key' => $this->razorpay->key(),
            'order_id' => $razorpayOrder['id'],
            'amount' => $razorpayOrder['amount'],
            'currency' => $razorpayOrder['currency'],
            'name' => 'Royal Indian Stones',
            'description' => 'Sample order '.$order->reference,
            'reference' => $order->reference,
            'prefill' => [
                'name' => $order->customer_name,
                'email' => $order->email,
                'contact' => $order->phone_country_code.$order->phone,
            ],
        ];
    }

    public function confirmPayment(SampleOrder $order, string $razorpayOrderId, string $paymentId, string $signature): SampleOrder
    {
        if ($order->payment_status === SamplePaymentStatus::Paid) {
            return $order;
        }
        if (! $this->ownsRazorpayOrder($order, $razorpayOrderId)) {
            throw ValidationException::withMessages(['payment' => 'The payment order does not match this sample order.']);
        }
        if (! $this->razorpay->verifyPaymentSignature($razorpayOrderId, $paymentId, $signature)) {
            $this->markFailed($order, 'Payment signature verification failed.');
            throw ValidationException::withMessages(['payment' => 'Payment could not be verified. You can try again.']);
        }

        try {
            $payment = $this->razorpay->fetchPayment($paymentId);
        } catch (Throwable $exception) {
            // The payment is genuine but its details could not be read. Razorpay also reports it through the webhook.
            report($exception);
            throw ValidationException::withMessages(['received' => 'We received your payment but could not confirm it yet. Do not pay again. Check your order again in a few minutes, or contact us with your reference.']);
        }
        $paidAmount = ((int) ($payment['amount'] ?? 0)) / 100;
        $currency = strtoupper((string) ($payment['currency'] ?? ''));
        $status = (string) ($payment['status'] ?? '');
        if ($currency !== strtoupper((string) $order->currency) || abs($paidAmount - (float) $order->total) > 0.009) {
            $this->recordMismatch($order, $paymentId, $paidAmount, $currency);
            throw ValidationException::withMessages(['received' => 'We received your payment, but the order had changed since the payment window was opened. Do not pay again. We will contact you, or you can contact us with your reference.']);
        }
        if (! in_array($status, ['captured', 'authorized'], true)) {
            $this->markFailed($order, 'Payment was not captured.');
            throw ValidationException::withMessages(['payment' => 'Payment was not completed. You can try again.']);
        }

        return $this->markPaid($order, $razorpayOrderId, $paymentId, $signature, $payment);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): void
    {
        $event = (string) ($payload['event'] ?? '');
        $payment = $payload['payload']['payment']['entity'] ?? null;
        if (! is_array($payment)) {
            return;
        }

        $razorpayOrderId = (string) ($payment['order_id'] ?? '');
        $order = $razorpayOrderId === '' ? null : SampleOrder::query()
            ->where('razorpay_order_id', $razorpayOrderId)
            ->orWhereHas('paymentAttempts', fn ($query) => $query->where('razorpay_order_id', $razorpayOrderId))
            ->first();
        if (! $order instanceof SampleOrder) {
            return;
        }

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $amount = ((int) ($payment['amount'] ?? 0)) / 100;
            $currency = strtoupper((string) ($payment['currency'] ?? ''));
            if ($currency !== strtoupper((string) $order->currency) || abs($amount - (float) $order->total) > 0.009) {
                $this->recordMismatch($order, (string) ($payment['id'] ?? ''), $amount, $currency);

                return;
            }
            $this->markPaid($order, $razorpayOrderId, (string) ($payment['id'] ?? ''), null, $payment);
        }

        if ($event === 'payment.failed') {
            $this->markFailed($order, 'Razorpay reported a failed payment.');
        }
    }

    /**
     * The unpaid Razorpay order already opened for this total, so reloading the page does not replace it.
     *
     * @return array{id: string, amount: int, currency: string}|null
     */
    private function openRazorpayOrder(SampleOrder $order): ?array
    {
        $attempt = $order->paymentAttempts()
            ->where('status', 'created')
            ->where('currency', $order->currency)
            ->whereNotNull('razorpay_order_id')
            ->latest('id')
            ->first();
        if (! $attempt instanceof SamplePaymentAttempt || (float) $attempt->amount !== (float) $order->total) {
            return null;
        }

        return [
            'id' => (string) $attempt->razorpay_order_id,
            'amount' => (int) ($attempt->payload['amount'] ?? round((float) $attempt->amount * 100)),
            'currency' => $attempt->currency,
        ];
    }

    private function ownsRazorpayOrder(SampleOrder $order, string $razorpayOrderId): bool
    {
        return $order->razorpay_order_id === $razorpayOrderId
            || $order->paymentAttempts()->where('razorpay_order_id', $razorpayOrderId)->exists();
    }

    /**
     * Record a verified payment once. The browser and the webhook can both report the same payment.
     *
     * @param  array<string, mixed>  $payment
     */
    private function markPaid(SampleOrder $order, string $razorpayOrderId, string $paymentId, ?string $signature, array $payment): SampleOrder
    {
        $newlyPaid = DB::transaction(function () use ($order, $razorpayOrderId, $paymentId, $signature, $payment): bool {
            $locked = SampleOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->razorpay_payment_id === $paymentId) {
                return false;
            }

            if (in_array($locked->payment_status, [SamplePaymentStatus::Paid, SamplePaymentStatus::Refunded], true)) {
                $this->recordOnce($locked, 'Another payment ('.$paymentId.') arrived for this order. Check Razorpay and refund it if needed.');

                return false;
            }

            $cancelled = $locked->status === SampleOrderStatus::Cancelled;
            $locked->forceFill([
                'status' => $cancelled ? SampleOrderStatus::Cancelled : SampleOrderStatus::Paid,
                'payment_status' => SamplePaymentStatus::Paid,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $paymentId,
                'paid_at' => now(),
            ])->save();

            $locked->paymentAttempts()
                ->where('razorpay_order_id', $razorpayOrderId)
                ->latest('id')
                ->first()
                ?->forceFill([
                    'status' => 'paid',
                    'razorpay_payment_id' => $paymentId,
                    'razorpay_signature' => $signature,
                    'payload' => $payment,
                    'verified_at' => now(),
                ])->save();

            $this->recordOnce($locked, $cancelled
                ? 'Payment arrived after this order was cancelled. Refund it in Razorpay or reopen the order.'
                : 'Payment verified.');

            return ! $cancelled;
        });

        $fresh = $order->fresh(['items']);
        if ($newlyPaid) {
            $this->mailer->paid($fresh);
        }

        return $fresh;
    }

    private function markFailed(SampleOrder $order, string $note): void
    {
        DB::transaction(function () use ($order, $note): void {
            $locked = SampleOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->acceptsPayment()) {
                return;
            }

            $locked->forceFill([
                'status' => SampleOrderStatus::PaymentFailed,
                'payment_status' => SamplePaymentStatus::Failed,
            ])->save();

            SampleOrderEvent::query()->create([
                'sample_order_id' => $locked->id,
                'status' => SampleOrderStatus::PaymentFailed->value,
                'note' => $note,
            ]);
        });
    }

    /**
     * Money arrived for an amount the order no longer has, so a person has to settle it.
     */
    private function recordMismatch(SampleOrder $order, string $paymentId, float $amount, string $currency): void
    {
        $this->recordOnce($order, 'Payment '.$paymentId.' of '.$currency.' '.number_format($amount, 2).' does not match the order total. Check Razorpay, then refund it or contact the customer.');
    }

    private function recordOnce(SampleOrder $order, string $note): void
    {
        SampleOrderEvent::query()->firstOrCreate(
            ['sample_order_id' => $order->id, 'note' => $note],
            ['status' => $order->status->value],
        );
    }
}
