<?php

namespace App\Http\Controllers;

use App\Services\RazorpayGateway;
use App\Services\SampleCheckout;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayGateway $razorpay, SampleCheckout $checkout): Response
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        if (! $razorpay->verifyWebhook($payload, $signature)) {
            return response('Invalid signature', 400);
        }

        $decoded = json_decode($payload, true);
        if (is_array($decoded)) {
            $checkout->handleWebhook($decoded);
        }

        return response('ok');
    }
}
