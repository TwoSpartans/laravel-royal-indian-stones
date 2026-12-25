<?php

namespace App\Mail;

use App\Models\SampleOrder;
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
        return new Envelope(
            subject: ($this->forAdmin ? 'Paid sample order ' : 'Your sample order ').$this->order->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.sample-order-paid',
        );
    }
}
