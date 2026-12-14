<?php

namespace App\Mail;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Письмо об отмене мероприятия. Отправляется через очередь (database) после фиксации транзакции. */
class EventCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Event $event, public string $name, public string $reason)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: мероприятие «'.$this->event->title.'» отменено');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.event-cancelled');
    }
}
