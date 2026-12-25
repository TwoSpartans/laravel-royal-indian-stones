<?php

namespace App\Services;

use App\Mail\SampleOrderPaid;
use App\Mail\SampleOrderReceived;
use App\Mail\SampleOrderShipped;
use App\Models\SampleOrder;
use App\Support\OutboundMail;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends sample order emails after the response, so a mail problem never blocks an order.
 */
class SampleOrderMailer
{
    public function received(SampleOrder $order): void
    {
        $this->send([[$order->email, new SampleOrderReceived($order)]]);
    }

    public function paid(SampleOrder $order): void
    {
        $this->send([
            [(string) config('mail.enquiry_address'), new SampleOrderPaid($order, true)],
            [$order->email, new SampleOrderPaid($order, false)],
        ]);
    }

    public function shipped(SampleOrder $order): void
    {
        $this->send([[$order->email, new SampleOrderShipped($order)]]);
    }

    /**
     * @param  list<array{0: string, 1: Mailable}>  $messages
     */
    private function send(array $messages): void
    {
        defer(function () use ($messages): void {
            if (! OutboundMail::canSend()) {
                return;
            }

            foreach ($messages as [$address, $message]) {
                try {
                    Mail::to($address)->send($message);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
    }
}
