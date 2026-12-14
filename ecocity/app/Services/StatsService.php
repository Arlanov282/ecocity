<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Блок «EcoCity в цифрах» (главная и «О компании»). Кэшируется на stats_cache_minutes минут,
 * сбрасывается при смене статуса мероприятия и сохранении отметок присутствия.
 */
class StatsService
{
    public const CACHE_KEY = 'ecocity.stats';

    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes((int) config('ecocity.stats_cache_minutes')), fn () => $this->compute());
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function compute(): array
    {
        return [
            'users' => DB::table('users')->where('role', UserRole::User->value)->where('is_blocked', false)->count(),
            'teams' => DB::table('teams')->whereNull('disbanded_at')->count(),
            'events' => DB::table('events')->where('status', EventStatus::Completed->value)->count(),
            'volunteers' => DB::table('registration_members')
                ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
                ->join('events', 'events.id', '=', 'registrations.event_id')
                ->where('events.status', EventStatus::Completed->value)
                ->where('registrations.status', RegistrationStatus::Confirmed->value)
                ->where('registration_members.attended', true)
                ->count(),
        ];
    }
}
