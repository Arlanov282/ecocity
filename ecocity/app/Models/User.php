<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /** role, is_blocked и связанные поля никогда не заполняются из запроса. */
    protected $fillable = ['name', 'phone', 'email', 'password'];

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

    /** Email всегда хранится обрезанным и в нижнем регистре. */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class);
    }

    /** Текущая команда пользователя (или null). */
    public function currentTeam(): ?Team
    {
        return $this->activeMembership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        $m = $this->activeMembership;

        return $m !== null && $m->team_id === $team->id && $m->is_captain;
    }

    public function isMemberOf(Team $team): bool
    {
        $m = $this->activeMembership;

        return $m !== null && $m->team_id === $team->id;
    }
}
