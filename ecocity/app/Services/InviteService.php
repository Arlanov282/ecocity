<?php

namespace App\Services;

use App\Models\Invite;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InviteService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Создаёт приглашение и возвращает открытый токен. В БД хранится только SHA-256 хеш,
     * поэтому полная ссылка доступна капитану один раз — сразу после создания.
     *
     * @return array{0: Invite, 1: string}
     */
    public function create(Team $team, User $captain): array
    {
        // Str::random использует random_bytes() — криптографически стойкий генератор
        $token = Str::random(48);

        $invite = DB::transaction(function () use ($team, $captain, $token) {
            $invite = new Invite(['team_id' => $team->id]);
            $invite->created_by = $captain->id;
            $invite->token_hash = Invite::hashToken($token);
            $invite->expires_at = now()->addHours((int) config('ecocity.invite_ttl_hours'));
            $invite->max_uses = (int) config('ecocity.invite_max_uses');
            $invite->uses = 0;
            $invite->save();
            $this->audit->log('invite.created', $invite, [], ['team_id' => $team->id, 'expires_at' => $invite->expires_at, 'max_uses' => $invite->max_uses], $captain);

            return $invite;
        });

        return [$invite, $token];
    }

    public function revoke(Invite $invite, User $captain): void
    {
        DB::transaction(function () use ($invite, $captain) {
            $invite = Invite::lockForUpdate()->findOrFail($invite->id);
            if ($invite->revoked_at === null) {
                $invite->revoked_at = now();
                $invite->save();
                $this->audit->log('invite.revoked', $invite, [], ['revoked_at' => $invite->revoked_at], $captain);
            }
        });
    }

    /** Действующее приглашение по открытому токену или null (причина не раскрывается). */
    public function findUsable(string $token): ?Invite
    {
        if (strlen($token) < 40 || strlen($token) > 128) {
            return null;
        }
        $invite = Invite::where('token_hash', Invite::hashToken($token))->with('team')->first();
        if (! $invite || ! $invite->isUsable() || $invite->team->isDisbanded()) {
            return null;
        }

        return $invite;
    }
}
