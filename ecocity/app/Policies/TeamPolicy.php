<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): Response
    {
        return $team->isDisbanded() && ! $user->isAdmin() ? Response::denyAsNotFound() : Response::allow();
    }

    /** Администратор не может состоять в командах. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    /** Заявки, приглашения, исключение, передача капитанства. */
    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function kick(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && ($user->isAdmin() || $user->isCaptainOf($team));
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }
}
