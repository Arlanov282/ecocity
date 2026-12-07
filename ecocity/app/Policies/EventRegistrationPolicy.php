<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrationPolicy
{
    /** Отменить регистрацию может капитан команды-владельца (IDOR-защита). */
    public function cancel(User $user, EventRegistration $registration): bool
    {
        return $user->isCaptainOf($registration->team);
    }

    public function exclude(User $user, EventRegistration $registration): bool
    {
        return $user->isAdmin();
    }
}
