<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InviteService
{
    public function __construct(private AuditLogger $audit) {}

    /** @return array{0: TeamInvite, 1: string} приглашение и открытый токен (показывается один раз) */
    public function create(Team $team, User $captain): array
    {
        // 48 hex-символов из криптографически стойкого генератора.
        $token = bin2hex(random_bytes(24));

        $invite = new TeamInvite([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => TeamInvite::hashToken($token),
            'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours')),
            'max_uses' => (int) config('ecocity.invite_max_uses'),
        ]);
        $invite->save();
        $this->audit->log('invite.created', $invite, [], ['team_id' => $team->id, 'expires_at' => $invite->expires_at], $captain);

        return [$invite, $token];
    }

    /** Действующее приглашение по открытому токену или null (причина не раскрывается). */
    public function find(string $token): ?TeamInvite
    {
        if (strlen($token) < 40 || strlen($token) > 128) {
            return null;
        }
        $invite = TeamInvite::with('team')->where('token_hash', TeamInvite::hashToken($token))->first();
        if (! $invite || ! $invite->isUsable() || $invite->team->isDisbanded()) {
            return null;
        }

        return $invite;
    }

    public function revoke(TeamInvite $invite, User $captain): void
    {
        DB::transaction(function () use ($invite, $captain) {
            $invite = TeamInvite::whereKey($invite->id)->lockForUpdate()->firstOrFail();
            if ($invite->revoked_at === null) {
                $invite->revoked_at = now();
                $invite->save();
                $this->audit->log('invite.revoked', $invite, [], ['revoked_at' => $invite->revoked_at], $captain);
            }
        });
    }
}
