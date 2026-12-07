<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VolunteerApplication extends Model
{
    protected $fillable = ['full_name', 'email', 'phone', 'format', 'team_name', 'direction_id', 'comment', 'ip_address'];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'format' => ParticipationFormat::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(VolunteerApplicationSlot::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function slotLabels(): string
    {
        return $this->slots->map(fn ($s) => TimeSlot::from($s->slot)->label())->implode(', ');
    }
}
