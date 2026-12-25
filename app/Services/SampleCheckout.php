<?php

namespace App\Services;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Mail\SampleOrderPaid;
use App\Models\SampleCountry;
use App\Models\SampleOrder;
use App\Models\SampleOrderEvent;
use App\Models\SamplePaymentAttempt;
use App\Support\OutboundMail;
use App\Support\SampleDefaults;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SampleCheckout
{
    public function __construct(
        private SampleCartService $carts,
        private SamplePricing $pricing,
        private SampleConfiguration $configuration,
        private ReferenceGenerator $references,
        private RazorpayGateway $razorpay,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function place(Request $request, array $input): SampleOrder
    {
        SampleDefaults::ensure();
        $cart = $this->carts->cart($request);
        $quote = $this->pricing->quote($cart);
        if ($quote['lines'] === [] || $quote['total'] <= 0) {
            throw ValidationException::withMessages(['cart' => 'Add at least one available sample before checkout.']);
        }

        $country = strtoupper((string) $input['country']);
        $supported = SampleCountry::query()->supported()->where('iso2', $country)->exists();
        if (! $supported) {
            throw ValidationException::withMessages(['country' => 'Sample shipping is not available for the selected country.']);
        }

        $checkoutToken = (string) ($input['checkout_token'] ?? '');
        if ($checkoutToken !== '') {
            $existing = SampleOrder::query()->where('checkout_token', $checkoutToken)->first();
            if ($existing instanceof SampleOrder) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($cart, $quote, $input, $country, $checkoutToken): SampleOrder {
            $billingSame = (bool) ($input['billing_same_as_shipping'] ?? true);
            $order = SampleOrder::query()->create([
                'reference' => $this->references->next('SMP'),
                'checkout_token' => $checkoutToken !== '' ? $checkoutToken : Str::lower(Str::random(40)),
                'status' => SampleOrderStatus::PendingPayment,
                'payment_status' => SamplePaymentStatus::Pending,
                'customer_name' => $input['customer_name'],
                'company_name' => $input['company_name'] ?? null,
                'email' => $input['email'],
                'phone_country_code' => $input['phone_country_code'],
                'phone' => $input['phone'],
                'country' => $country,
                'shipping_address_line_1' => $input['shipping_address_line_1'],
                'shipping_address_line_2' => $input['shipping_address_line_2'] ?? null,
                'city' => $input['city'],
                'state' => $input['state'] ?? null,
                'postal_code' => $input['postal_code'],
                'billing_same_as_shipping' => $billingSame,
                'billing_name' => $billingSame ? $input['customer_name'] : ($input['billing_name'] ?? null),
                'billing_address_line_1' => $billingSame ? $input['shipping_address_line_1'] : ($input['billing_address_line_1'] ?? null),
                'billing_address_line_2' => $billingSame ? ($input['shipping_address_line_2'] ?? null) : ($input['billing_address_line_2'] ?? null),
                'billing_city' => $billingSame ? $input['city'] : ($input['billing_city'] ?? null),
                'billing_state' => $billingSame ? ($input['state'] ?? null) : ($input['billing_state'] ?? null),
                'billing_postal_code' => $billingSame ? $input['postal_code'] : ($input['billing_postal_code'] ?? null),
                'billing_country' => $billingSame ? $country : strtoupper((string) ($input['billing_country'] ?? $country)),
                'instructions' => $input['instructions'] ?? null,
                'currency' => $quote['currency'],
                'subtotal' => $quote['subtotal'],
                'shipping_amount' => $quote['shipping'],
                'total' => $quote['total'],
                'pricing_snapshot' => $quote,
            ]);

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

            SampleOrderEvent::query()->create([
                'sample_order_id' => $order->id,
                'status' => SampleOrderStatus::PendingPayment->value,
                'note' => 'Sample order created and awaiting payment.',
            ]);

            $cart->items()->delete();

            return $order->load('items');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function startPayment(SampleOrder $order): array
    {
        if ($order->payment_status === SamplePaymentStatus::Paid) {
            throw ValidationException::withMessages(['payment' => 'This sample order is already paid.']);
        }
        if (! $this->razorpay->isConfigured()) {
            throw ValidationException::withMessages(['payment' => 'Sample payment is not configured. Add Razorpay test keys before collecting payment.']);
        }

        $razorpayOrder = $this->razorpay->createOrder($order->reference, (float) $order->total, $order->currency);
        $order->forceFill(['razorpay_order_id' => $razorpayOrder['id']])->save();
        SamplePaymentAttempt::query()->create([
            'sample_order_id' => $order->id,
            'status' => 'created',
            'amount' => $order->total,
            'currency' => $order->currency,
            'razorpay_order_id' => $razorpayOrder['id'],
            'payload' => $razorpayOrder,
        ]);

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
        if ($order->razorpay_order_id !== $razorpayOrderId) {
            throw ValidationException::withMessages(['payment' => 'The payment order does not match this sample order.']);
        }
        if (! $this->razorpay->verifyPaymentSignature($razorpayOrderId, $paymentId, $signature)) {
            $this->markFailed($order, 'Payment signature verification failed.');
            throw ValidationException::withMessages(['payment' => 'Payment could not be verified. You can try again.']);
        }

        $payment = $this->razorpay->fetchPayment($paymentId);
        $paidAmount = ((int) ($payment['amount'] ?? 0)) / 100;
        $currency = strtoupper((string) ($payment['currency'] ?? ''));
        $status = (string) ($payment['status'] ?? '');
        if ($currency !== strtoupper((string) $order->currency) || abs($paidAmount - (float) $order->total) > 0.009) {
            $this->markFailed($order, 'Payment amount did not match the sample order.');
            throw ValidationException::withMessages(['payment' => 'The paid amount did not match this sample order.']);
        }
        if (! in_array($status, ['captured', 'authorized'], true)) {
            $this->markFailed($order, 'Payment was not captured.');
            throw ValidationException::withMessages(['payment' => 'Payment was not completed. You can try again.']);
        }

        return $this->markPaid($order, $paymentId, $signature, $payment);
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
        $order = SampleOrder::query()->where('razorpay_order_id', $razorpayOrderId)->first();
        if (! $order instanceof SampleOrder) {
            return;
        }

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $amount = ((int) ($payment['amount'] ?? 0)) / 100;
            $currency = strtoupper((string) ($payment['currency'] ?? ''));
            if ($currency !== strtoupper((string) $order->currency) || abs($amount - (float) $order->total) > 0.009) {
                return;
            }
            $this->markPaid($order, (string) ($payment['id'] ?? ''), null, $payment);
        }

        if ($event === 'payment.failed') {
            $this->markFailed($order, 'Razorpay reported a failed payment.');
        }
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function markPaid(SampleOrder $order, string $paymentId, ?string $signature, array $payment): SampleOrder
    {
        if ($order->payment_status === SamplePaymentStatus::Paid) {
            return $order;
        }

        $order->forceFill([
            'status' => SampleOrderStatus::Paid,
            'payment_status' => SamplePaymentStatus::Paid,
            'razorpay_payment_id' => $paymentId,
            'paid_at' => now(),
        ])->save();

        SamplePaymentAttempt::query()
            ->where('sample_order_id', $order->id)
            ->where('razorpay_order_id', $order->razorpay_order_id)
            ->latest('id')
            ->first()
            ?->forceFill([
                'status' => 'paid',
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
                'payload' => $payment,
                'verified_at' => now(),
            ])->save();

        SampleOrderEvent::query()->create([
            'sample_order_id' => $order->id,
            'status' => SampleOrderStatus::Paid->value,
            'note' => 'Payment verified.',
        ]);

        $this->notifyPaid($order->fresh(['items']));

        return $order->fresh(['items']);
    }

    private function markFailed(SampleOrder $order, string $note): void
    {
        if ($order->payment_status === SamplePaymentStatus::Paid) {
            return;
        }

        $order->forceFill([
            'status' => SampleOrderStatus::PaymentFailed,
            'payment_status' => SamplePaymentStatus::Failed,
        ])->save();

        SampleOrderEvent::query()->create([
            'sample_order_id' => $order->id,
            'status' => SampleOrderStatus::PaymentFailed->value,
            'note' => $note,
        ]);
    }

    private function notifyPaid(SampleOrder $order): void
    {
        defer(function () use ($order): void {
            if (! OutboundMail::canSend()) {
                return;
            }

            try {
                Mail::to($order->email)->send(new SampleOrderPaid($order, false));
                Mail::to((string) config('mail.enquiry_address'))->send(new SampleOrderPaid($order, true));
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
