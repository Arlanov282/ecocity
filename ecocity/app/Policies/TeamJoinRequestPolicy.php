<?php

namespace App\Policies;

use App\Models\TeamJoinRequest;
use App\Models\User;

class TeamJoinRequestPolicy
{
    public function withdraw(User $user, TeamJoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    public function decide(User $user, TeamJoinRequest $request): bool
    {
        return $user->isCaptainOf($request->team);
    }
}
