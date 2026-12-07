<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemporaryPasswordMail extends Mailable
{
    use Queueable;

    public function __construct(public string $name, public string $email, public string $password) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка волонтёра одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.temporary-password');
    }
}
