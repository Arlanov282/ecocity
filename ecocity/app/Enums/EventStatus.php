<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Черновик',
            self::Open => 'Регистрация открыта',
            self::Closed => 'Регистрация закрыта',
            self::Completed => 'Завершено',
            self::Cancelled => 'Отменено',
        };
    }

    /**
     * Статусы, в которые допускается переход из текущего (без учёта условий по времени и данным —
     * их проверяет EventStatusService).
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::Draft, self::Closed, self::Cancelled],
            self::Closed => [self::Open, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Видимые не администраторам статусы. */
    public static function publicValues(): array
    {
        return array_values(array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s !== self::Draft)));
    }

    public function cssClass(): string
    {
        return 'status--'.$this->value;
    }
}
