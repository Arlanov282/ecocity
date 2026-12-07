<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Команды, заявки на вступление, членство, капитанство (раздел 6). */
class TeamMembershipService
{
    public function __construct(
        private EventRegistrationService $registrations,
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    public function createTeam(User $user, array $data): Team
    {
        return DB::transaction(function () use ($user, $data) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->assertCanJoinAnyTeam($user);

            $team = new Team($data);
            $team->created_by = $user->id;
            try {
                $team->save();
            } catch (QueryException $e) {
                // Защита уровня БД (уникальный индекс по генерируемому столбцу).
                throw new BusinessRuleException(__('messages.team_name_taken'));
            }

            $member = new TeamMember(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
            $member->is_captain = true;
            $member->save();

            $this->annulPendingRequests($user);
            $this->audit->log('team.created', $team, [], ['name' => $team->name], $user);

            return $team;
        });
    }

    public function updateTeam(Team $team, array $data, User $actor): Team
    {
        $team->fill($data);
        [$old, $new] = $this->audit->diff($team);
        try {
            $team->save();
        } catch (QueryException) {
            throw new BusinessRuleException(__('messages.team_name_taken'));
        }
        if ($old) {
            $this->audit->log('team.updated', $team, $old, $new, $actor);
        }

        return $team;
    }

    // ---------- Заявки на вступление ----------

    public function apply(User $user, Team $team): TeamJoinRequest
    {
        return DB::transaction(function () use ($user, $team) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $this->assertCanJoinAnyTeam($user);
            if ($team->isDisbanded()) {
                throw new BusinessRuleException(__('messages.team_disbanded'));
            }

            $last = TeamJoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->latest('id')->first();
            if ($last && $last->status === JoinRequestStatus::Pending) {
                throw new BusinessRuleException(__('messages.request_pending_exists', ['team' => $team->name]));
            }
            if ($last && $last->status === JoinRequestStatus::Rejected) {
                $allowedAt = $last->decided_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                if ($allowedAt->isFuture()) {
                    throw new BusinessRuleException(__('messages.reapply_cooldown', ['team' => $team->name, 'datetime' => fmt_dt($allowedAt)]));
                }
            }
            $this->assertTeamHasRoom($team);

            $request = new TeamJoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
            $request->status = JoinRequestStatus::Pending;
            $request->save();

            $this->notifier->teamCaptain($team, 'join_request',
                "Новая заявка на вступление в команду «{$team->name}» от пользователя {$user->name}.", route('teams.show', $team));
            $this->audit->log('join_request.created', $request, [], ['team_id' => $team->id], $user);

            return $request;
        });
    }

    public function withdraw(TeamJoinRequest $request, User $user): void
    {
        DB::transaction(function () use ($request, $user) {
            $request = TeamJoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);
            $request->status = JoinRequestStatus::Withdrawn;
            $request->decided_at = now();
            $request->save();
            $this->audit->log('join_request.withdrawn', $request, ['status' => 'pending'], ['status' => 'withdrawn'], $user);
        });
    }

    public function approve(TeamJoinRequest $request, User $captain): void
    {
        DB::transaction(function () use ($request, $captain) {
            $team = Team::whereKey($request->team_id)->lockForUpdate()->firstOrFail();
            $request = TeamJoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);
            $applicant = User::whereKey($request->user_id)->lockForUpdate()->firstOrFail();

            $this->addMember($team, $applicant, $captain);

            $request->status = JoinRequestStatus::Approved;
            $request->decided_by = $captain->id;
            $request->decided_at = now();
            $request->save();

            $this->notifier->user($applicant, 'join_request_approved',
                "Ваша заявка в команду «{$team->name}» одобрена.", route('teams.show', $team));
            $this->audit->log('join_request.approved', $request, ['status' => 'pending'], ['status' => 'approved'], $captain);
        });
    }

    public function reject(TeamJoinRequest $request, User $captain, ?string $comment): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $request = TeamJoinRequest::with('team')->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);
            $request->status = JoinRequestStatus::Rejected;
            $request->captain_comment = $comment;
            $request->decided_by = $captain->id;
            $request->decided_at = now();
            $request->save();

            $text = "Ваша заявка в команду «{$request->team->name}» отклонена.".($comment ? " Комментарий капитана: {$comment}" : '');
            $this->notifier->user($request->user, 'join_request_rejected', $text, route('teams.show', $request->team));
            $this->audit->log('join_request.rejected', $request, ['status' => 'pending'], ['status' => 'rejected'], $captain);
        });
    }

    // ---------- Членство ----------

    /** Присоединение по приглашению; счётчик использований увеличивается атомарно. */
    public function joinByInvite(TeamInvite $invite, User $user): Team
    {
        return DB::transaction(function () use ($invite, $user) {
            $team = Team::whereKey($invite->team_id)->lockForUpdate()->firstOrFail();
            $invite = TeamInvite::whereKey($invite->id)->lockForUpdate()->firstOrFail();
            if (! $invite->isUsable() || $team->isDisbanded()) {
                throw new InvalidInviteException;
            }
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $this->addMember($team, $user, $user);

            // Условное атомарное увеличение: лимит не будет превышен даже при гонке.
            $updated = TeamInvite::whereKey($invite->id)->whereColumn('uses', '<', 'max_uses')->increment('uses');
            if ($updated === 0) {
                throw new InvalidInviteException;
            }
            $this->audit->log('team.joined_by_invite', $team, [], ['user_id' => $user->id, 'invite_id' => $invite->id], $user);

            return $team;
        });
    }

    public function leave(User $user): ?Team
    {
        return DB::transaction(function () use ($user) {
            $membership = $this->membershipOrFail($user);
            $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
            $membership = TeamMember::whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($membership->is_captain) {
                $others = $team->activeMembers()->where('user_id', '!=', $user->id)->count();
                if ($others > 0) {
                    throw new BusinessRuleException(__('messages.captain_cannot_leave'));
                }
                $this->disband($team, LeaveReason::Disbanded, $user);

                return null;
            }

            $this->removeMember($team, $membership, LeaveReason::Left, $user);

            return $team;
        });
    }

    public function kick(Team $team, User $target, User $actor): void
    {
        DB::transaction(function () use ($team, $target, $actor) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $membership = TeamMember::where('team_id', $team->id)->where('user_id', $target->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $membership) {
                throw new BusinessRuleException(__('messages.not_a_member'));
            }
            if ($membership->is_captain) {
                throw new BusinessRuleException(__('messages.captain_cannot_kick_self'));
            }
            $reason = $actor->isAdmin() ? LeaveReason::KickedByAdmin : LeaveReason::KickedByCaptain;
            $this->removeMember($team, $membership, $reason, $actor);

            $this->notifier->user($target, 'member_kicked', "Вы исключены из команды «{$team->name}» ({$reason->label()}).", route('teams.index'));
        });
    }

    public function transferCaptain(Team $team, User $captain, User $newCaptain, string $password): void
    {
        if (! Hash::check($password, $captain->password)) {
            throw new BusinessRuleException(__('messages.wrong_password'));
        }

        DB::transaction(function () use ($team, $captain, $newCaptain) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $current = TeamMember::where('team_id', $team->id)->whereNull('left_at')->where('is_captain', true)
                ->lockForUpdate()->firstOrFail();
            if ($current->user_id !== $captain->id) {
                abort(403);
            }
            $next = TeamMember::where('team_id', $team->id)->where('user_id', $newCaptain->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $next || $next->id === $current->id) {
                throw new BusinessRuleException(__('messages.not_a_member'));
            }

            // Сначала снимаем флаг у текущего капитана — уникальный индекс «один капитан».
            $current->is_captain = false;
            $current->save();
            $next->is_captain = true;
            $next->save();

            $this->notifier->teamMembers($team, 'captain_transferred',
                "Права капитана команды «{$team->name}» переданы пользователю {$newCaptain->name}.", route('teams.show', $team));
            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $captain->id], ['captain_id' => $newCaptain->id], $captain);
        });
    }

    /** Расформирование: регистрации отменяются, заявки аннулируются, приглашения отзываются. */
    public function disband(Team $team, LeaveReason $memberReason, User|false $actor): void
    {
        DB::transaction(function () use ($team, $memberReason, $actor) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $this->registrations->cancelForDisband($team);

            foreach ($team->joinRequests()->where('status', JoinRequestStatus::Pending->value)->with('user')->get() as $request) {
                $request->status = JoinRequestStatus::Annulled;
                $request->decided_at = now();
                $request->save();
                $this->notifier->user($request->user, 'join_request_annulled', "Ваша заявка в команду «{$team->name}» аннулирована: команда расформирована.");
            }
            $team->invites()->whereNull('revoked_at')->update(['revoked_at' => now()]);

            foreach ($team->activeMembers()->get() as $member) {
                $member->left_at = now();
                $member->leave_reason = $memberReason;
                $member->save();
            }
            $team->disbanded_at = now();
            $team->save();

            $this->audit->log('team.disbanded', $team, [], ['disbanded_at' => $team->disbanded_at], $actor);
        });
    }

    /** Исключение из команды при блокировке пользователя (раздел 5.5). */
    public function removeOnBlock(User $user, User $admin): void
    {
        $membership = TeamMember::where('user_id', $user->id)->whereNull('left_at')->first();
        if (! $membership) {
            return;
        }
        $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
        $membership = TeamMember::whereKey($membership->id)->lockForUpdate()->firstOrFail();

        if ($membership->is_captain) {
            $others = $team->activeMembers()->where('user_id', '!=', $user->id)->count();
            if ($others > 0) {
                throw new BusinessRuleException(__('messages.block_captain', ['team' => $team->name]));
            }
            $this->disband($team, LeaveReason::Blocked, $admin);

            return;
        }
        $this->removeMember($team, $membership, LeaveReason::Blocked, $admin);
    }

    public function annulPendingRequests(User $user, ?int $exceptId = null): void
    {
        $requests = TeamJoinRequest::with('team')->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->lockForUpdate()->get();

        foreach ($requests as $request) {
            $request->status = JoinRequestStatus::Annulled;
            $request->decided_at = now();
            $request->save();
            $this->notifier->user($user, 'join_request_annulled',
                "Ваша заявка в команду «{$request->team->name}» аннулирована, так как вы вступили в другую команду.");
        }
    }

    // ---------- Внутренние методы ----------

    /** Добавление участника со всеми проверками (членство, лимит, раздел 8.4). */
    private function addMember(Team $team, User $user, User $actor): TeamMember
    {
        $this->assertCanJoinAnyTeam($user);
        if ($team->isDisbanded()) {
            throw new BusinessRuleException(__('messages.team_disbanded'));
        }
        $this->assertTeamHasRoom($team);

        $this->registrations->applyCompositionChange($team, [$user->id], []);

        $member = TeamMember::create(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
        $this->annulPendingRequests($user);
        $this->audit->log('team.member_added', $team, [], ['user_id' => $user->id], $actor);

        return $member;
    }

    private function removeMember(Team $team, TeamMember $membership, LeaveReason $reason, User|false $actor): void
    {
        $this->registrations->applyCompositionChange($team, [], [$membership->user_id]);

        $membership->left_at = now();
        $membership->leave_reason = $reason;
        $membership->save();
        $this->audit->log('team.member_removed', $team, ['user_id' => $membership->user_id], ['reason' => $reason->value], $actor);
    }

    private function assertCanJoinAnyTeam(User $user): void
    {
        if ($user->isAdmin()) {
            throw new BusinessRuleException(__('messages.admin_no_teams'));
        }
        $current = TeamMember::with('team')->where('user_id', $user->id)->whereNull('left_at')->first();
        if ($current) {
            throw new BusinessRuleException(__('messages.already_in_team', ['team' => $current->team->name]));
        }
    }

    private function assertTeamHasRoom(Team $team): void
    {
        $max = (int) config('ecocity.max_team_size');
        if ($team->activeMembers()->count() >= $max) {
            throw new BusinessRuleException(__('messages.team_full', ['team' => $team->name, 'max' => $max]));
        }
    }

    private function assertPending(TeamJoinRequest $request): void
    {
        if ($request->status !== JoinRequestStatus::Pending) {
            throw new BusinessRuleException(__('messages.request_not_pending'));
        }
    }

    private function membershipOrFail(User $user): TeamMember
    {
        $membership = TeamMember::where('user_id', $user->id)->whereNull('left_at')->first();
        if (! $membership) {
            throw new BusinessRuleException(__('messages.not_a_member'));
        }

        return $membership;
    }
}
