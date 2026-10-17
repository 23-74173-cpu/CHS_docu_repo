<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class GuestAcknowledgementMail extends Mailable
{
    public function __construct(public readonly string $reference, public readonly string $acknowledgementUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'UIM tracking receipt confirmation');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.guest-acknowledgement');
    }
}
