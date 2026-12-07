<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VolunteerRejectedMail extends Mailable
{
    use Queueable;

    public function __construct(public string $name, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: решение по заявке волонтёра');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.volunteer-rejected');
    }
}
