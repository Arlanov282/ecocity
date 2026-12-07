<?php

namespace App\Enums;

enum JoinRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Annulled = 'annulled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На рассмотрении',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
            self::Withdrawn => 'Отозвана',
            self::Annulled => 'Аннулирована',
        };
    }

    public function allowedTransitions(): array
    {
        return $this === self::Pending
            ? [self::Approved, self::Rejected, self::Withdrawn, self::Annulled]
            : [];
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
