<?php

namespace App\Policies;

use App\Models\JoinRequest;
use App\Models\User;

class JoinRequestPolicy
{
    public function withdraw(User $user, JoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    public function decide(User $user, JoinRequest $request): bool
    {
        return $user->isCaptainOf($request->team);
    }
}
