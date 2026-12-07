<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    /** status, version, image, cancel_reason устанавливаются только сервисами. */
    protected $fillable = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address',
        'capacity', 'registration_starts_at', 'registration_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'capacity' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'confirmed');
    }

    public function waitlistRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'waitlist')
            ->orderBy('waitlisted_at')->orderBy('id');
    }

    public function registrationMembers(): HasManyThrough
    {
        return $this->hasManyThrough(RegistrationMember::class, EventRegistration::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** Занятые места = люди в подтверждённых регистрациях (одним подзапросом, без N+1). */
    public function scopeWithSeats(Builder $q): Builder
    {
        return $q->withCount([
            'registrationMembers as occupied_seats' => fn ($m) => $m->where('event_registrations.status', 'confirmed'),
            'registrations as waitlist_count' => fn ($r) => $r->where('status', 'waitlist'),
        ]);
    }

    public function scopeVisibleFor(Builder $q, ?User $user): Builder
    {
        return $user?->isAdmin() ? $q : $q->where('status', '!=', EventStatus::Draft->value);
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return $this->registrationMembers()->where('event_registrations.status', 'confirmed')->count();
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->occupiedSeats());
    }

    public function registrationNotStarted(): bool
    {
        return now()->lt($this->registration_starts_at);
    }

    public function registrationPeriodActive(): bool
    {
        return now()->betweenIncluded($this->registration_starts_at, $this->registration_ends_at);
    }

    /** Регистрация реально открыта: статус и период. */
    public function acceptsRegistrations(): bool
    {
        return $this->status === EventStatus::Open && $this->registrationPeriodActive();
    }

    public function durationLabel(): string
    {
        $minutes = $this->starts_at->diffInMinutes($this->ends_at);
        $h = intdiv((int) $minutes, 60);
        $m = (int) $minutes % 60;

        return $h.' ч'.($m ? ' '.$m.' мин' : '');
    }

    public function imageUrl(string $size = 'thumb'): string
    {
        if ($this->image) {
            return Storage::disk('public')->url("events/{$this->image}_{$size}.webp");
        }

        return $this->direction?->placeholderUrl() ?? asset('images/hero.jpg');
    }
}
