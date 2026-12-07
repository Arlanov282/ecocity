<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRegistration extends Model
{
    protected $fillable = ['event_id', 'team_id', 'team_size', 'created_by'];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'waitlisted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'team_size' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    /** Позиция в листе ожидания (1, 2, …). */
    public function waitlistPosition(): ?int
    {
        if ($this->status !== RegistrationStatus::Waitlist) {
            return null;
        }

        return self::where('event_id', $this->event_id)->where('status', 'waitlist')
            ->where(fn ($q) => $q->where('waitlisted_at', '<', $this->waitlisted_at)
                ->orWhere(fn ($q) => $q->where('waitlisted_at', $this->waitlisted_at)->where('id', '<', $this->id)))
            ->count() + 1;
    }
}
