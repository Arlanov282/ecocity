<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    protected $fillable = ['full_name', 'email', 'phone', 'format', 'team_name', 'direction_id', 'time_slots', 'comment'];

    protected function casts(): array
    {
        return [
            'format' => ParticipationFormat::class,
            'status' => VolunteerApplicationStatus::class,
            'time_slots' => 'array',
            'consent_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function timeSlotLabels(): string
    {
        return collect($this->time_slots ?? [])
            ->map(fn ($v) => TimeSlot::tryFrom($v)?->label())
            ->filter()->implode(', ');
    }
}
