<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['disbanded_at' => 'datetime'];
    }

    /** Название очищается от лишних пробелов, name_key — ключ уникальности. */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn ($value) => [
            'name' => Text::squish($value),
            'name_key' => Text::key($value),
        ]);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('disbanded_at');
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class)->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'confirmed');
    }

    public static function findActiveByName(?string $name): ?self
    {
        return self::active()->where('name_key', Text::key($name))->first();
    }
}
