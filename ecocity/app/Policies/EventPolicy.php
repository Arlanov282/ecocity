<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /** Черновик виден только администратору (остальным контроллер отвечает 404). */
    public function view(?User $user, Event $event): bool
    {
        return $event->status !== EventStatus::Draft || ($user?->isAdmin() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function manageRegistrations(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function markAttendance(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }
}
