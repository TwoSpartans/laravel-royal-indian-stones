<?php

namespace App\Mail;

use App\Models\Enquiry;
use App\Models\EnquiryReply;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnquiryReplySent extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry, public EnquiryReply $reply) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reply to inquiry '.$this->enquiry->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.enquiry-reply',
        );
    }
}
