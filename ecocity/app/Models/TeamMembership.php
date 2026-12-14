<?php

namespace App\Models;

use App\Enums\MembershipEndReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMembership extends Model
{
    public $timestamps = false;

    protected $fillable = ['team_id', 'user_id', 'joined_at'];

    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'end_reason' => MembershipEndReason::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
