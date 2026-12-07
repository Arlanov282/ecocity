<?php

/*
 * Настраиваемые ограничения EcoCity.
 * Значения читаются только через config('ecocity.*'); изменение файла
 * сразу меняет поведение системы (не выполняйте php artisan config:cache).
 */
return [
    'min_team_size' => 2,
    'max_team_size' => 10,
    'invite_ttl_hours' => 72,
    'invite_max_uses' => 5,
    'reapply_cooldown_hours' => 24,
    'volunteer_form_rate_limit' => 3,
    'login_max_attempts' => 5,
    'login_lock_seconds' => 60,
    'stats_cache_minutes' => 10,
    'attendance_edit_days' => 7,
    'max_event_hours' => 12,
    'display_timezone' => 'Asia/Almaty',
    'display_format' => 'd.m.Y H:i',

    'contacts' => [
        'address' => 'г. Астана, ул. Кенесары, 40, офис 12',
        'phone' => '+7 (7172) 55-12-34',
        'email' => 'info@ecocity.kz',
        'hours' => 'Пн–Пт, 09:00–18:00',
    ],
];
