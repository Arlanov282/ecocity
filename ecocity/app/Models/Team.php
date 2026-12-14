<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['disbanded_at' => 'datetime'];
    }

    /** Нормализация названия: обрезка и схлопывание повторяющихся пробелов. */
    public static function normalizeName(?string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $name) ?? '');
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => self::normalizeName($value));
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('teams.disbanded_at');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class)->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

    public function captain(): ?User
    {
        return $this->captainMembership?->user;
    }
}
