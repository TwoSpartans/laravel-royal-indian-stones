<?php

namespace App\Http\Controllers;

use App\Enums\SamplePaymentStatus;
use App\Http\Requests\StoreSampleCheckoutRequest;
use App\Models\SampleCountry;
use App\Models\SampleOrder;
use App\Services\RazorpayGateway;
use App\Services\SampleCartService;
use App\Services\SampleCheckout;
use App\Support\SampleDefaults;
use App\Support\SampleOrderAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SampleCheckoutController extends Controller
{
    public function create(Request $request, SampleCartService $carts, RazorpayGateway $razorpay): View|RedirectResponse
    {
        SampleDefaults::ensure();
        $quote = $carts->quote($request);
        if ($quote['lines'] === []) {
            return redirect()->route('samples.cart')->with('error', 'Add a sample before checkout.');
        }

        $token = (string) $request->session()->get('sample_checkout_token', '');
        if ($token === '') {
            $token = Str::lower(Str::random(40));
            $request->session()->put('sample_checkout_token', $token);
        }

        return view('samples.checkout', [
            'quote' => $quote,
            'countries' => SampleCountry::query()->supported()->get(),
            'checkoutToken' => $token,
            'paymentsConfigured' => $razorpay->isConfigured(),
            'active' => 'samples',
            'title' => 'Sample checkout | Royal Indian Stones',
            'description' => 'Enter shipping details for your natural stone samples.',
            'robots' => 'noindex,nofollow',
        ]);
    }

    public function store(StoreSampleCheckoutRequest $request, SampleCheckout $checkout, SampleOrderAccess $access): RedirectResponse
    {
        $order = $checkout->place($request, $request->validated());
        $access->remember($request, $order);
        $request->session()->forget('sample_checkout_token');

        return redirect()->route('samples.pay', $order);
    }

    public function pay(Request $request, SampleOrder $sampleOrder, SampleCheckout $checkout, RazorpayGateway $razorpay, SampleOrderAccess $access): View|RedirectResponse
    {
        if (! $access->allows($request, $sampleOrder)) {
            return $this->denyPublicOrderAccess();
        }

        if ($sampleOrder->payment_status === SamplePaymentStatus::Paid) {
            return redirect()->route('samples.confirmation', $sampleOrder);
        }

        $payment = null;
        $paymentError = null;
        if (! $sampleOrder->acceptsPayment()) {
            $paymentError = 'This order is closed, so it cannot be paid. Please contact us if you still need the samples.';
        } elseif ($razorpay->isConfigured()) {
            try {
                $payment = $checkout->startPayment($sampleOrder);
            } catch (\Throwable $exception) {
                report($exception);
                $paymentError = 'Payment could not be started. Please try again.';
            }
        }

        return view('samples.pay', [
            'order' => $sampleOrder->load('items'),
            'payment' => $payment,
            'paymentError' => $paymentError,
            'paymentsConfigured' => $razorpay->isConfigured(),
            'active' => 'samples',
            'title' => 'Pay for samples | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ]);
    }

    public function confirm(Request $request, SampleOrder $sampleOrder, SampleCheckout $checkout, SampleOrderAccess $access): JsonResponse|RedirectResponse
    {
        if (! $access->allows($request, $sampleOrder)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Enter the order reference and email to view this sample order.',
                ], 403);
            }

            return $this->denyPublicOrderAccess();
        }

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $order = $checkout->confirmPayment(
            $sampleOrder,
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature'],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('samples.confirmation', $order),
            ]);
        }

        return redirect()->route('samples.confirmation', $order);
    }

    public function confirmation(Request $request, SampleOrder $sampleOrder, SampleOrderAccess $access): View|RedirectResponse
    {
        if (! $access->allows($request, $sampleOrder)) {
            return $this->denyPublicOrderAccess();
        }

        return view('samples.confirmation', [
            'order' => $sampleOrder->load('items'),
            'active' => 'samples',
            'title' => 'Sample order '.$sampleOrder->reference.' | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ]);
    }

    private function denyPublicOrderAccess(): RedirectResponse
    {
        return redirect()
            ->route('samples.track')
            ->withErrors(['reference' => 'Enter the order reference and email to view this sample order.']);
    }
}
