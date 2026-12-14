<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Внутреннее уведомление (канал database). Отправляется синхронно внутри транзакции,
 * поэтому при откате транзакции запись уведомления тоже откатывается.
 */
class EcoNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $message,
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
