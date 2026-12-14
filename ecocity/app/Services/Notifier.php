<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use App\Notifications\EcoNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    /** @param User|iterable<User> $users */
    public function send(User|iterable $users, string $kind, string $message, ?string $url = null): void
    {
        $list = $users instanceof User ? collect([$users]) : collect($users);
        $list = $list->filter()->unique('id');
        if ($list->isEmpty()) {
            return;
        }
        Notification::sendNow($list, new EcoNotification($kind, $message, $url));
    }

    /** Активные участники команды. */
    public function teamMembers(Team $team): Collection
    {
        return User::query()
            ->whereIn('id', $team->activeMemberships()->select('user_id'))
            ->get();
    }

    public function teamCaptain(Team $team): ?User
    {
        $m = $team->captainMembership()->with('user')->first();

        return $m?->user;
    }

    public function admins(): Collection
    {
        return User::where('role', 'admin')->where('is_blocked', false)->get();
    }
}
