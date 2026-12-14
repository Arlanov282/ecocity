<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case CancelledByTeam = 'cancelled_team';
    case ExcludedByAdmin = 'excluded_admin';
    case CancelledByEvent = 'cancelled_event';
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

    /** Действующая регистрация — подтверждённая или в листе ожидания. */
    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlist], true);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Waitlist => [self::Confirmed, self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent, self::WaitlistExpired],
            self::Confirmed => [self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent],
            default => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public static function activeValues(): array
    {
        return [self::Confirmed->value, self::Waitlist->value];
    }

    public function cssClass(): string
    {
        return 'reg--'.$this->value;
    }
}
