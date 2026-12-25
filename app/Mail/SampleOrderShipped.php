<?php

namespace App\Mail;

use App\Models\SampleOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SampleOrderShipped extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SampleOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your samples are on their way, '.$this->order->reference);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.samples.message',
            text: 'mail.samples.message-text',
            with: [
                'heading' => 'Your samples are on their way',
                'intro' => array_filter(['Good news, '.$this->order->customer_name.'. We have sent your samples.', $this->trackingLine()]),
                'notes' => [],
                'button' => $this->order->tracking_url
                    ? ['Follow the parcel', $this->order->tracking_url]
                    : ['View your order', route('samples.track', ['reference' => $this->order->reference])],
            ],
        );
    }

    private function trackingLine(): ?string
    {
        if (blank($this->order->tracking_number)) {
            return null;
        }

        return trim('Carrier and tracking number: '.trim($this->order->tracking_carrier.' '.$this->order->tracking_number)).'.';
    }
}
