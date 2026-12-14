<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Временный пароль при одобрении заявки волонтёра. Пароль нигде не сохраняется в открытом виде. */
class TemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $login,
        public string $temporaryPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка волонтёра одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.temporary-password');
    }
}
