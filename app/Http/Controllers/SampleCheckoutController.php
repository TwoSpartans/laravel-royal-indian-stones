<?php

namespace App\Http\Controllers;

use App\Enums\SamplePaymentStatus;
use App\Http\Requests\SaveSampleDetailsRequest;
use App\Models\SampleCountry;
use App\Models\SampleOrder;
use App\Services\RazorpayGateway;
use App\Services\SampleCartService;
use App\Services\SampleCheckout;
use App\Services\SampleConfiguration;
use App\Support\SampleDefaults;
use App\Support\SampleDetails;
use App\Support\SampleOffer;
use App\Support\SampleOrderAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SampleCheckoutController extends Controller
{
    public function details(Request $request, SampleCartService $carts, SampleConfiguration $configuration): View|RedirectResponse
    {
        $quote = $carts->quote($request);
        if ($blocked = $this->selectionProblem($quote)) {
            return $blocked;
        }
        if (! SampleCountry::query()->exists()) {
            SampleDefaults::ensure();
        }

        return view('samples.details', [
            'quote' => $quote,
            'details' => SampleDetails::saved($request),
            'countries' => SampleCountry::query()->supported()->get(),
            'offer' => new SampleOffer($configuration->settings()),
            ...$this->page('Your details'),
        ]);
    }

    public function saveDetails(SaveSampleDetailsRequest $request): RedirectResponse
    {
        SampleDetails::save($request, $request->validated());

        return redirect()->route($request->isLeaving() ? 'samples.index' : 'samples.review');
    }

    public function review(Request $request, SampleCartService $carts, SampleConfiguration $configuration, RazorpayGateway $razorpay): View|RedirectResponse
    {
        $quote = $carts->quote($request);
        if ($blocked = $this->selectionProblem($quote) ?? $this->detailsProblem($request)) {
            return $blocked;
        }
        $this->checkoutToken($request);
        $details = SampleDetails::saved($request);

        return view('samples.review', [
            'quote' => $quote,
            'details' => $details,
            'countryNames' => SampleCountry::query()->pluck('name', 'iso2'),
            'openOrder' => $request->session()->get(SampleCartService::OPEN_ORDER_KEY),
            'paymentsConfigured' => $razorpay->isConfigured(),
            'offer' => new SampleOffer($configuration->settings()),
            ...$this->page('Review your order'),
        ]);
    }

    public function place(Request $request, SampleCartService $carts, SampleCheckout $checkout, SampleOrderAccess $access): RedirectResponse
    {
        if ($blocked = $this->selectionProblem($carts->quote($request)) ?? $this->detailsProblem($request)) {
            return $blocked;
        }

        $order = $checkout->place($request, SampleDetails::saved($request), $this->checkoutToken($request));
        $access->remember($request, $order);
        $request->session()->put(SampleCartService::OPEN_ORDER_KEY, $order->reference);

        return redirect()->route('samples.pay', $order)->with('open_payment', true);
    }

    public function pay(Request $request, SampleOrder $sampleOrder, SampleCheckout $checkout, SampleConfiguration $configuration, RazorpayGateway $razorpay, SampleOrderAccess $access): View|RedirectResponse
    {
        if (! $access->allows($request, $sampleOrder)) {
            return $this->denyPublicOrderAccess();
        }
        if ($sampleOrder->payment_status === SamplePaymentStatus::Paid) {
            return redirect()->route('samples.confirmation', $sampleOrder);
        }

        $payment = null;
        $problem = null;
        if (! $sampleOrder->acceptsPayment()) {
            $problem = 'This order is closed, so it cannot be paid. Contact us if you still need the samples.';
        } elseif (! $razorpay->isConfigured()) {
            $problem = 'Online payment is temporarily unavailable. Your order is saved and nothing has been charged. Try again later or contact us.';
        } else {
            try {
                $payment = $checkout->startPayment($sampleOrder);
            } catch (Throwable $exception) {
                report($exception);
                $problem = 'The payment window could not be opened. Your order is saved and nothing has been charged. Reload this page to try again.';
            }
        }

        return view('samples.pay', [
            'order' => $sampleOrder,
            'payment' => $payment,
            'problem' => $problem,
            'editable' => $sampleOrder->acceptsPayment() && $request->session()->get(SampleCartService::OPEN_ORDER_KEY) === $sampleOrder->reference,
            'offer' => new SampleOffer($configuration->settings()),
            ...$this->page('Pay for your samples'),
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

    public function confirmation(Request $request, SampleOrder $sampleOrder, SampleCartService $carts, SampleConfiguration $configuration, SampleOrderAccess $access): View|RedirectResponse
    {
        if (! $access->allows($request, $sampleOrder)) {
            return $this->denyPublicOrderAccess();
        }
        $carts->find($request);

        return view('samples.confirmation', [
            'order' => $sampleOrder,
            'countryNames' => SampleCountry::query()->pluck('name', 'iso2'),
            'offer' => new SampleOffer($configuration->settings()),
            ...$this->page('Sample order '.$sampleOrder->reference),
        ]);
    }

    /**
     * @param  array<string, mixed>  $quote
     */
    private function selectionProblem(array $quote): ?RedirectResponse
    {
        if ($quote['unavailable'] !== []) {
            return redirect()->route('samples.index')->with('error', 'Some samples are no longer available. Remove them to continue.');
        }

        return $quote['lines'] === []
            ? redirect()->route('samples.index')->with('error', 'Choose at least one sample to continue.')
            : null;
    }

    /**
     * The saved details are checked again here, because a country can be switched off after the form was sent.
     */
    private function detailsProblem(Request $request): ?RedirectResponse
    {
        $details = SampleDetails::saved($request);
        $validator = Validator::make($details, SampleDetails::rules($details), SampleDetails::messages());
        if ($validator->passes()) {
            return null;
        }

        $redirect = redirect()->route('samples.details');

        return $details === [] ? $redirect : $redirect->withErrors($validator);
    }

    private function checkoutToken(Request $request): string
    {
        $token = (string) $request->session()->get(SampleCartService::CHECKOUT_TOKEN_KEY, '');
        if ($token === '') {
            $token = Str::lower(Str::random(40));
            $request->session()->put(SampleCartService::CHECKOUT_TOKEN_KEY, $token);
        }

        return $token;
    }

    /**
     * @return array<string, string>
     */
    private function page(string $title): array
    {
        return [
            'active' => 'samples',
            'title' => $title.' | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ];
    }

    private function denyPublicOrderAccess(): RedirectResponse
    {
        return redirect()
            ->route('samples.track')
            ->withErrors(['reference' => 'Enter the order reference and email to view this sample order.']);
    }
}
