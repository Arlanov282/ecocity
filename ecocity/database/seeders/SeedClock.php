<?php

namespace Database\Seeders;

use Illuminate\Support\Carbon;

/**
 * Время «D» — момент запуска сидера. at(7, '10:00') = дата D + 7 суток, 10:00 Asia/Almaty (→ UTC).
 */
class SeedClock
{
    private static ?Carbon $d = null;

    public static function d(): Carbon
    {
        return (self::$d ??= Carbon::now())->copy();
    }

    public static function reset(): void
    {
        self::$d = null;
    }

    public static function at(int $days, string $time): Carbon
    {
        return Carbon::now(config('ecocity.display_timezone'))
            ->startOfDay()->addDays($days)->setTimeFromTimeString($time)->utc();
    }

    public static function days(int $days): Carbon
    {
        return self::d()->addDays($days);
    }

    public static function hours(int $hours): Carbon
    {
        return self::d()->addHours($hours);
    }
}
