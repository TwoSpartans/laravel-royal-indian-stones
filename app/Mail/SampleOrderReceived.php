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

class SampleOrderReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SampleOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We have your sample order '.$this->order->reference);
    }

    public function content(): Content
    {
        $offer = new SampleOffer(SampleSetting::current());

        return new Content(
            view: 'mail.samples.message',
            text: 'mail.samples.message-text',
            with: [
                'heading' => 'We have your sample order',
                'intro' => ['Thank you, '.$this->order->customer_name.'. Your samples are saved under the reference below.', 'We prepare them as soon as your payment is confirmed. If you have already paid, you will get a second email shortly.'],
                'notes' => array_filter([$offer->refunds()]),
                'button' => ['View or pay for your order', route('samples.track', ['reference' => $this->order->reference])],
            ],
        );
    }
}
