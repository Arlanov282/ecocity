<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    public function __construct(
        private TeamMembershipService $teams,
        private AuditLogger $audit,
    ) {}

    /** Блокировка: исключение из команды по правилам членства, затем флаг блокировки. */
    public function block(User $user, User $admin, string $reason): void
    {
        DB::transaction(function () use ($user, $admin, $reason) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            if ($user->isAdmin()) {
                throw BusinessRuleException::trans('cannot_block_admin');
            }
            if ($user->is_blocked) {
                return;
            }

            $this->teams->removeForBlock($user, $admin);

            $user->is_blocked = true;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
            $user->save();

            // Завершаем все сеансы пользователя
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->audit->log('user.blocked', $user, ['is_blocked' => false], ['is_blocked' => true, 'reason' => $reason], $admin);
        });
    }

    public function unblock(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            if (! $user->is_blocked) {
                return;
            }
            $user->is_blocked = false;
            $user->blocked_reason = null;
            $user->blocked_at = null;
            $user->save();
            $this->audit->log('user.unblocked', $user, ['is_blocked' => true], ['is_blocked' => false], $admin);
        });
    }
}
