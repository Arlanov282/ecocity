<?php

use App\Support\LocalTime;
use App\Support\Phone;

if (! function_exists('fmt_dt')) {
    /** Дата и время в формате ДД.ММ.ГГГГ ЧЧ:ММ (Asia/Almaty). */
    function fmt_dt(?DateTimeInterface $value): string
    {
        return LocalTime::format($value);
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date(?DateTimeInterface $value): string
    {
        return LocalTime::date($value);
    }
}

if (! function_exists('fmt_phone')) {
    function fmt_phone(?string $phone): string
    {
        return Phone::format($phone);
    }
}

if (! function_exists('nav_current')) {
    /** Атрибут aria-current для пункта меню, если текущий маршрут относится к разделу. */
    function nav_current(string ...$patterns): string
    {
        return request()->routeIs(...$patterns) ? 'aria-current="page"' : '';
    }
}

if (! function_exists('canonical_url')) {
    /** Канонический URL без параметра page=1. */
    function canonical_url(): string
    {
        $query = request()->query();
        if (isset($query['page']) && (string) $query['page'] === '1') {
            unset($query['page']);
        }
        ksort($query);

        return url()->current().($query ? '?'.http_build_query($query) : '');
    }
}
