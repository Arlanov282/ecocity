<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventStatusChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event_id', 'from_status', 'to_status', 'user_id', 'comment'];

    protected function casts(): array
    {
        return [
            'from_status' => EventStatus::class,
            'to_status' => EventStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actorName(): string
    {
        return $this->user?->name ?? 'Система';
    }
}
