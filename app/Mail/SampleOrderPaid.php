<?php

namespace App\Mail;

use App\Models\SampleOrder;
use App\Models\SampleSetting;
use App\Support\SampleOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SampleOrderPaid extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SampleOrder $order, public bool $forAdmin) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->forAdmin ? 'Paid sample order ' : 'Payment received for sample order ').$this->order->reference);
    }

    public function content(): Content
    {
        $offer = new SampleOffer(SampleSetting::current());

        return new Content(
            view: 'mail.samples.message',
            text: 'mail.samples.message-text',
            with: [
                'heading' => $this->forAdmin ? 'A sample order has been paid' : 'Your payment is confirmed',
                'intro' => $this->forAdmin
                    ? [$this->order->customer_name.' has paid. The samples can be prepared.']
                    : array_filter(['Thank you, '.$this->order->customer_name.'. We are preparing your samples.', $offer->dispatch() ? $offer->dispatch().'. We will email you when they are on their way.' : null]),
                'notes' => $this->forAdmin ? [] : array_filter([$offer->refunds()]),
                'button' => $this->forAdmin
                    ? ['Open the order', route('admin.sample-orders.show', $this->order)]
                    : ['Track your order', route('samples.track', ['reference' => $this->order->reference])],
                'forAdmin' => $this->forAdmin,
            ],
        );
    }
}
