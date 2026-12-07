<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /** role, is_blocked, must_change_password никогда не заполняются из запроса. */
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class)->latestOfMany();
    }

    public function registrationMemberships(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    public function currentTeam(): ?Team
    {
        return $this->activeMembership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        $m = $this->activeMembership;

        return $m && $m->team_id === $team->id && $m->is_captain;
    }

    public function isMemberOf(Team $team): bool
    {
        return $this->activeMembership?->team_id === $team->id;
    }
}
