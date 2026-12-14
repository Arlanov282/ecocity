<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Invite;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Команды и членство: создание, заявки, вступление, выход, исключение, капитанство, расформирование.
 * Любое изменение состава проходит проверки EventRegistrationService::applyRosterChange (раздел 8.4)
 * в той же транзакции.
 */
class TeamMembershipService
{
    public function __construct(
        private EventRegistrationService $registrations,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    public function createTeam(User $user, array $data): Team
    {
        return DB::transaction(function () use ($user, $data) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $this->assertCanJoinAnyTeam($user);

            $team = new Team(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            try {
                $team->save();
            } catch (QueryException $e) {
                throw $this->isDuplicate($e) ? BusinessRuleException::trans('team_name_taken') : $e;
            }

            $membership = new TeamMembership(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
            $membership->is_captain = true;
            $this->saveMembership($membership, $user);
            $this->annulPendingRequests($user);

            $this->audit->log('team.created', $team, [], ['name' => $team->name, 'captain_id' => $user->id], $user);

            return $team;
        });
    }

    public function updateTeam(Team $team, array $data, User $actor): Team
    {
        return DB::transaction(function () use ($team, $data, $actor) {
            $team = Team::lockForUpdate()->findOrFail($team->id);
            $before = $team->only(['name', 'description']);
            $team->fill(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            try {
                $team->save();
            } catch (QueryException $e) {
                throw $this->isDuplicate($e) ? BusinessRuleException::trans('team_name_taken') : $e;
            }
            [$old, $new] = $this->audit->diff($before, $team->only(['name', 'description']));
            if ($new) {
                $this->audit->log('team.updated', $team, $old, $new, $actor);
            }

            return $team;
        });
    }

    /** Подача заявки на вступление. */
    public function apply(User $user, Team $team): JoinRequest
    {
        return DB::transaction(function () use ($user, $team) {
            $team = Team::lockForUpdate()->findOrFail($team->id);
            $user = User::lockForUpdate()->findOrFail($user->id);
            if ($team->isDisbanded()) {
                abort(404);
            }
            $this->assertCanJoinAnyTeam($user);

            $pending = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)->exists();
            if ($pending) {
                throw BusinessRuleException::trans('pending_request_exists', ['team' => $team->name]);
            }

            $lastRejected = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Rejected->value)
                ->latest('decided_at')->first();
            if ($lastRejected) {
                $allowedAt = $lastRejected->decided_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                if ($allowedAt->isFuture()) {
                    throw BusinessRuleException::trans('reapply_later', ['team' => $team->name, 'datetime' => LocalTime::format($allowedAt)]);
                }
            }

            $this->assertTeamHasRoom($team);

            $request = $this->createRequest($team, $user);

            return $request;
        });
    }

    /** Создание заявки без проверки повторной подачи (используется также при одобрении заявки волонтёра). */
    public function createRequest(Team $team, User $user): JoinRequest
    {
        $request = new JoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
        $request->status = JoinRequestStatus::Pending;
        try {
            $request->save();
        } catch (QueryException $e) {
            throw $this->isDuplicate($e) ? BusinessRuleException::trans('pending_request_exists', ['team' => $team->name]) : $e;
        }

        $this->audit->log('join_request.created', $request, [], ['team_id' => $team->id, 'user_id' => $user->id], $user);
        $this->notifier->send(
            $this->notifier->teamCaptain($team),
            'join_request_new',
            "Новая заявка на вступление в команду «{$team->name}» от пользователя {$user->name}.",
            route('teams.show', $team),
        );

        return $request;
    }

    public function withdraw(JoinRequest $request, User $user): void
    {
        DB::transaction(function () use ($request, $user) {
            $request = JoinRequest::lockForUpdate()->findOrFail($request->id);
            if ($request->status !== JoinRequestStatus::Pending) {
                throw BusinessRuleException::trans('request_not_pending');
            }
            $request->status = JoinRequestStatus::Withdrawn;
            $request->decided_at = now();
            $request->save();
            $this->audit->log('join_request.withdrawn', $request, ['status' => 'pending'], ['status' => 'withdrawn'], $user);
        });
    }

    /** Одобрение заявки капитаном: проверка лимита команды и регистраций (8.4), аннулирование прочих заявок. */
    public function approve(JoinRequest $request, User $captain): void
    {
        DB::transaction(function () use ($request, $captain) {
            $team = Team::lockForUpdate()->findOrFail($request->team_id);
            $request = JoinRequest::lockForUpdate()->findOrFail($request->id);
            $applicant = User::lockForUpdate()->findOrFail($request->user_id);

            if ($request->status !== JoinRequestStatus::Pending) {
                throw BusinessRuleException::trans('request_not_pending');
            }
            if ($applicant->is_blocked) {
                throw BusinessRuleException::trans('user_is_blocked');
            }
            $this->assertCanJoinAnyTeam($applicant);
            $this->assertTeamHasRoom($team);

            $this->addMember($team, $applicant, $captain);

            $request->status = JoinRequestStatus::Approved;
            $request->decided_by = $captain->id;
            $request->decided_at = now();
            $request->save();

            $this->audit->log('join_request.approved', $request, ['status' => 'pending'], ['status' => 'approved'], $captain);
            $this->notifier->send($applicant, 'join_request_approved', "Ваша заявка в команду «{$team->name}» одобрена.", route('teams.show', $team));
        });
    }

    public function reject(JoinRequest $request, User $captain, ?string $comment): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $team = Team::lockForUpdate()->findOrFail($request->team_id);
            $request = JoinRequest::lockForUpdate()->findOrFail($request->id);
            if ($request->status !== JoinRequestStatus::Pending) {
                throw BusinessRuleException::trans('request_not_pending');
            }
            $request->status = JoinRequestStatus::Rejected;
            $request->comment = $comment;
            $request->decided_by = $captain->id;
            $request->decided_at = now();
            $request->save();

            $this->audit->log('join_request.rejected', $request, ['status' => 'pending'], ['status' => 'rejected', 'comment' => $comment], $captain);
            $text = "Ваша заявка в команду «{$team->name}» отклонена.".($comment ? " Комментарий капитана: {$comment}" : '');
            $this->notifier->send($request->user, 'join_request_rejected', $text, route('teams.show', $team));
        });
    }

    /** Вступление по приглашению. Счётчик использований увеличивается атомарно. */
    public function joinByInvite(Invite $invite, User $user): Team
    {
        return DB::transaction(function () use ($invite, $user) {
            $team = Team::lockForUpdate()->findOrFail($invite->team_id);
            $user = User::lockForUpdate()->findOrFail($user->id);

            // Атомарное увеличение: UPDATE … WHERE uses < max_uses. При одновременных переходах
            // лимит не будет превышен — лишние запросы получат 0 изменённых строк.
            $affected = Invite::whereKey($invite->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->whereColumn('uses', '<', 'max_uses')
                ->increment('uses');
            if ($affected !== 1 || $team->isDisbanded()) {
                throw new BusinessRuleException(__('messages.invite_invalid'));
            }

            $this->assertCanJoinAnyTeam($user);
            $this->assertTeamHasRoom($team);
            $this->addMember($team, $user, $user);

            return $team;
        });
    }

    /** Добровольный выход. Капитан с другими участниками выйти не может; единственный участник расформировывает команду. */
    public function leave(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $membership = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->firstOrFail();
            $team = Team::lockForUpdate()->findOrFail($membership->team_id);
            $membership = TeamMembership::lockForUpdate()->findOrFail($membership->id);

            if ($membership->is_captain) {
                $others = $team->activeMemberships()->where('user_id', '!=', $user->id)->count();
                if ($others > 0) {
                    throw BusinessRuleException::trans('captain_cannot_leave');
                }
                $this->disband($team, $user);

                return true;
            }

            $this->removeMember($team, $membership, MembershipEndReason::Left, $user);

            return false;
        });
    }

    /** Исключение участника капитаном или администратором. */
    public function kick(Team $team, User $member, User $actor): void
    {
        DB::transaction(function () use ($team, $member, $actor) {
            $team = Team::lockForUpdate()->findOrFail($team->id);
            $membership = TeamMembership::where('team_id', $team->id)->where('user_id', $member->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $membership) {
                throw BusinessRuleException::trans('not_team_member');
            }
            if ($membership->is_captain) {
                throw BusinessRuleException::trans('captain_cannot_kick_self');
            }

            $reason = $actor->isAdmin() ? MembershipEndReason::KickedByAdmin : MembershipEndReason::KickedByCaptain;
            $this->removeMember($team, $membership, $reason, $actor);
            $this->notifier->send($member, 'member_kicked', "Вы исключены из команды «{$team->name}».", route('teams.index'));
        });
    }

    /** Передача капитанства участнику своей команды (пароль проверяется в Form Request). */
    public function transferCaptain(Team $team, User $captain, User $newCaptain): void
    {
        DB::transaction(function () use ($team, $captain, $newCaptain) {
            $team = Team::lockForUpdate()->findOrFail($team->id);
            $current = TeamMembership::where('team_id', $team->id)->where('user_id', $captain->id)
                ->whereNull('left_at')->where('is_captain', true)->lockForUpdate()->first();
            $next = TeamMembership::where('team_id', $team->id)->where('user_id', $newCaptain->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $current) {
                abort(403);
            }
            if (! $next || $next->id === $current->id) {
                throw BusinessRuleException::trans('not_team_member');
            }

            // Сначала снимаем флаг, затем ставим новому — иначе сработает уникальный индекс «один капитан».
            $current->is_captain = false;
            $current->save();
            $next->is_captain = true;
            $next->save();

            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $captain->id], ['captain_id' => $newCaptain->id], $captain);
            $this->notifier->send(
                $this->notifier->teamMembers($team),
                'captain_transferred',
                "Права капитана команды «{$team->name}» переданы пользователю {$newCaptain->name}.",
                route('teams.show', $team),
            );
        });
    }

    /**
     * Удаление пользователя из команды при блокировке (раздел 5.5).
     * Вызывается из UserAdminService внутри транзакции.
     */
    public function removeForBlock(User $user, User $admin): void
    {
        $membership = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->first();
        if (! $membership) {
            return;
        }
        $team = Team::lockForUpdate()->findOrFail($membership->team_id);
        $membership = TeamMembership::lockForUpdate()->findOrFail($membership->id);

        if ($membership->is_captain) {
            $others = $team->activeMemberships()->where('user_id', '!=', $user->id)->count();
            if ($others > 0) {
                throw BusinessRuleException::trans('captain_block_transfer', ['team' => $team->name]);
            }
            $this->disband($team, $admin, MembershipEndReason::Blocked);

            return;
        }

        $this->removeMember($team, $membership, MembershipEndReason::Blocked, $admin);
    }

    /** Аннулирует все заявки пользователя на рассмотрении (при вступлении в любую команду). */
    public function annulPendingRequests(User $user): void
    {
        $pending = JoinRequest::where('user_id', $user->id)->where('status', JoinRequestStatus::Pending->value)
            ->with('team')->lockForUpdate()->get();
        foreach ($pending as $request) {
            $request->status = JoinRequestStatus::Annulled;
            $request->decided_at = now();
            $request->save();
            $this->notifier->send($user, 'join_request_annulled', "Ваша заявка в команду «{$request->team->name}» аннулирована, так как вы вступили в другую команду.", route('teams.show', $request->team));
        }
    }

    private function addMember(Team $team, User $user, User $actor): void
    {
        // Проверки раздела 8.4 и синхронизация регистраций — до добавления
        $this->registrations->applyRosterChange($team, $user, +1);

        $membership = new TeamMembership(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
        $membership->is_captain = false;
        $this->saveMembership($membership, $user);
        $this->annulPendingRequests($user);

        $this->audit->log('team.member_joined', $team, [], ['user_id' => $user->id], $actor);
    }

    private function removeMember(Team $team, TeamMembership $membership, MembershipEndReason $reason, User $actor): void
    {
        $this->registrations->applyRosterChange($team, $membership->user, -1);

        $membership->left_at = now();
        $membership->end_reason = $reason;
        $membership->save();

        $this->audit->log('team.member_left', $team, ['user_id' => $membership->user_id], ['reason' => $reason->value], $actor);
    }

    /** Расформирование: отмена регистраций (если допустимо), аннулирование заявок, отзыв приглашений. */
    private function disband(Team $team, User $actor, MembershipEndReason $reason = MembershipEndReason::Disbanded): void
    {
        $this->registrations->cancelAllForDisband($team, $actor);

        $members = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->lockForUpdate()->get();
        foreach ($members as $m) {
            $m->left_at = now();
            $m->end_reason = $reason;
            $m->save();
        }

        $requests = JoinRequest::where('team_id', $team->id)->where('status', JoinRequestStatus::Pending->value)->with('user')->get();
        foreach ($requests as $request) {
            $request->status = JoinRequestStatus::Annulled;
            $request->decided_at = now();
            $request->save();
            $this->notifier->send($request->user, 'join_request_annulled', "Ваша заявка в команду «{$team->name}» аннулирована: команда расформирована.");
        }

        Invite::where('team_id', $team->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $team->disbanded_at = now();
        $team->save();

        $this->audit->log('team.disbanded', $team, [], ['disbanded_at' => $team->disbanded_at], $actor);
    }

    private function assertCanJoinAnyTeam(User $user): void
    {
        if ($user->isAdmin()) {
            throw BusinessRuleException::trans('admin_cannot_join');
        }
        $current = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->with('team')->first();
        if ($current) {
            throw BusinessRuleException::trans('already_in_team', ['team' => $current->team->name]);
        }
    }

    private function assertTeamHasRoom(Team $team): void
    {
        $max = (int) config('ecocity.max_team_size');
        if ($team->activeMemberships()->count() >= $max) {
            throw BusinessRuleException::trans('team_full', ['team' => $team->name, 'max' => $max]);
        }
    }

    private function saveMembership(TeamMembership $membership, User $user): void
    {
        try {
            $membership->save();
        } catch (QueryException $e) {
            if ($this->isDuplicate($e)) {
                $team = $user->fresh()->currentTeam();
                throw BusinessRuleException::trans('already_in_team', ['team' => $team?->name ?? '']);
            }
            throw $e;
        }
    }

    private function isDuplicate(QueryException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062;
    }
}
