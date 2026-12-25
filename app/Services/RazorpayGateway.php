<?php

namespace App\Services;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use RuntimeException;

class RazorpayGateway
{
    public function isConfigured(): bool
    {
        return $this->key() !== '' && $this->secret() !== '';
    }

    public function key(): string
    {
        return trim((string) config('services.razorpay.key'));
    }

    public function mode(): string
    {
        $mode = strtolower(trim((string) config('services.razorpay.mode', 'test')));

        return $mode === 'live' ? 'live' : 'test';
    }

    /**
     * @return array{id: string, amount: int, currency: string}
     */
    public function createOrder(string $receipt, float $amount, string $currency): array
    {
        $this->guardConfigured();
        $this->guardLiveCharges();

        $order = $this->api()->order->create([
            'receipt' => $receipt,
            'amount' => $this->minorUnits($amount),
            'currency' => strtoupper($currency),
            'payment_capture' => 1,
        ]);

        return [
            'id' => (string) $order['id'],
            'amount' => (int) $order['amount'],
            'currency' => (string) $order['currency'],
        ];
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $this->guardConfigured();

        try {
            $this->api()->utility->verifyPaymentSignature([
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
            ]);

            return true;
        } catch (SignatureVerificationError) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchPayment(string $paymentId): array
    {
        $this->guardConfigured();
        $payment = $this->api()->payment->fetch($paymentId);

        return $payment->toArray();
    }

    public function verifyWebhook(string $payload, string $signature): bool
    {
        $secret = trim((string) config('services.razorpay.webhook_secret'));
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    public function minorUnits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function api(): Api
    {
        return new Api($this->key(), $this->secret());
    }

    private function secret(): string
    {
        return trim((string) config('services.razorpay.secret'));
    }

    private function guardConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Sample payments are not configured.');
        }
    }

    /**
     * Real money is only taken on the production site, with live keys and RAZORPAY_MODE set to live.
     */
    private function guardLiveCharges(): void
    {
        $liveKey = str_starts_with($this->key(), 'rzp_live_');
        if ($liveKey !== ($this->mode() === 'live')) {
            throw new RuntimeException('RAZORPAY_MODE does not match the type of Razorpay key.');
        }

        if ($liveKey && ! app()->isProduction()) {
            throw new RuntimeException('Live Razorpay charges are disabled outside production.');
        }
    }
}
