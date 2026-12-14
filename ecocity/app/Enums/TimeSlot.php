<?php

namespace App\Enums;

enum TimeSlot: string
{
    case WeekdayMorning = 'weekday_morning';
    case WeekdayEvening = 'weekday_evening';
    case Weekend = 'weekend';

    public function label(): string
    {
        return match ($this) {
            self::WeekdayMorning => 'Будние дни утром',
            self::WeekdayEvening => 'Будние дни вечером',
            self::Weekend => 'Выходные дни',
        };
    }
}
