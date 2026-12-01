<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerAccessLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $customerName, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your completed tasks',
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.customer-access-link',
        );
    }
}
