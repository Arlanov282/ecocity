<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Даты хранятся в UTC, вводятся и отображаются в часовом поясе config('ecocity.display_timezone').
 */
class LocalTime
{
    public const FORMAT = 'd.m.Y H:i';

    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public static function tz(): string
    {
        return config('ecocity.display_timezone', 'Asia/Almaty');
    }

    public static function format(?DateTimeInterface $value, string $format = self::FORMAT): string
    {
        if ($value === null) {
            return '';
        }

        return CarbonImmutable::instance($value)->setTimezone(self::tz())->format($format);
    }

    public static function date(?DateTimeInterface $value): string
    {
        return self::format($value, 'd.m.Y');
    }

    /** Значение для input[type=datetime-local] */
    public static function input(?DateTimeInterface $value): string
    {
        return self::format($value, self::INPUT_FORMAT);
    }

    /** Разбор введённого пользователем значения (Asia/Almaty) в UTC. */
    public static function parse(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return CarbonImmutable::parse($value, self::tz())->utc();
    }

    /** Текущий момент в поясе отображения (для вычисления года в подвале и т. п.). */
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::tz());
    }
}
