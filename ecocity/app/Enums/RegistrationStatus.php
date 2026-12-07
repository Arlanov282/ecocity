<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case CancelledByTeam = 'cancelled_by_team';
    case ExcludedByAdmin = 'excluded_by_admin';
    case CancelledByEvent = 'cancelled_by_event';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlist => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::ExcludedByAdmin => 'Исключена администратором',
            self::CancelledByEvent => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    /** Допустимые переходы статуса регистрации. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Confirmed => [self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent],
            self::Waitlist => [self::Confirmed, self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent, self::WaitlistExpired],
            default => [],
        };
    }

    public function isActive(): bool
    {
        return $this === self::Confirmed || $this === self::Waitlist;
    }

    public static function activeValues(): array
    {
        return [self::Confirmed->value, self::Waitlist->value];
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
