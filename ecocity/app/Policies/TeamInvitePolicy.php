<?php

namespace App\Policies;

use App\Models\TeamInvite;
use App\Models\User;

class TeamInvitePolicy
{
    public function accept(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function revoke(User $user, TeamInvite $invite): bool
    {
        return $user->isCaptainOf($invite->team);
    }
}
