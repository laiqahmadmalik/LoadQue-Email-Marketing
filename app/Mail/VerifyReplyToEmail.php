<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyReplyToEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $senderName,
        public string $verificationUrl
    ) {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify Your Reply-To Email Address',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-reply-to',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
