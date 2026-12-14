<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invite extends Model
{
    protected $fillable = ['team_id'];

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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture() && $this->uses < $this->max_uses;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            $this->uses >= $this->max_uses => 'Исчерпано',
            $this->expires_at->isPast() => 'Истёк срок',
            default => 'Активно',
        };
    }
}
