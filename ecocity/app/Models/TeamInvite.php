<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamInvite extends Model
{
    protected $fillable = ['team_id', 'created_by', 'token_hash', 'expires_at', 'max_uses'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at->isFuture()
            && $this->uses < $this->max_uses;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            $this->uses >= $this->max_uses => 'Исчерпано',
            $this->expires_at->isPast() => 'Истекло',
            default => 'Активно',
        };
    }
}
