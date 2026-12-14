<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Расформированные команды видит только администратор. */
    public function view(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() || $user->isAdmin();
    }

    /** Создавать команды могут только пользователи (администратор не может состоять в командах). */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }

    /** Редактирование и управление (заявки, приглашения, исключение, капитанство, регистрации) — только капитан своей команды. */
    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function manage(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    public function register(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    public function leave(User $user, Team $team): bool
    {
        return $user->isMemberOf($team);
    }
}
