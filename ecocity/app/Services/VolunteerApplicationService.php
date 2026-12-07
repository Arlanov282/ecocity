<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Mail\TemporaryPasswordMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Предварительные заявки волонтёров (разделы 4.4, 5.4). */
class VolunteerApplicationService
{
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    public function submit(array $data, string $ip): VolunteerApplication
    {
        return DB::transaction(function () use ($data, $ip) {
            $application = new VolunteerApplication([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'format' => $data['format'],
                'team_name' => $data['format'] === ParticipationFormat::Team->value ? $data['team_name'] : null,
                'direction_id' => $data['direction_id'],
                'comment' => $data['comment'] ?? null,
                'ip_address' => $ip,
            ]);
            $application->status = ApplicationStatus::Pending;
            $application->save();

            DB::table('volunteer_application_slots')->insert(array_map(fn ($slot) => [
                'volunteer_application_id' => $application->id,
                'slot' => $slot,
            ], array_values(array_unique($data['slots']))));

            $this->notifier->admins('volunteer_application',
                "Новая заявка волонтёра №{$application->id}: {$application->full_name}.",
                Route::has('applications.index') ? route('applications.index') : null);
            $this->audit->log('volunteer_application.created', $application, [], ['email' => $application->email], false);

            return $application;
        });
    }

    /**
     * Одобрение: пользователь + временный пароль + (при необходимости) заявка в команду.
     *
     * @return array{user: User, warning: ?string}
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        return DB::transaction(function () use ($application, $admin) {
            // Блокировка строки защищает от двойной обработки двумя администраторами.
            $application = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== ApplicationStatus::Pending) {
                throw new BusinessRuleException(__('messages.application_reviewed', ['id' => $application->id]));
            }
            if (User::where('email', $application->email)->exists()) {
                throw new BusinessRuleException(__('messages.application_user_exists', ['email' => $application->email]));
            }
            if (User::where('phone', $application->phone)->exists()) {
                throw new BusinessRuleException(__('messages.application_phone_exists', ['phone' => fmt_phone($application->phone)]));
            }

            $password = Str::password(12, symbols: false);
            $user = new User([
                'name' => $application->full_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'password' => $password,
            ]);
            $user->role = UserRole::User;
            $user->must_change_password = true;
            $user->save();

            $application->status = ApplicationStatus::Approved;
            $application->user_id = $user->id;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->save();

            $warning = null;
            if ($application->format === ParticipationFormat::Team && $application->team_name) {
                $team = Team::findActiveByName($application->team_name);
                if (! $team) {
                    $warning = __('messages.application_team_not_found', ['team' => $application->team_name]);
                } else {
                    try {
                        app(TeamMembershipService::class)->apply($user, $team);
                    } catch (BusinessRuleException $e) {
                        $warning = __('messages.application_team_request_failed', ['team' => $team->name, 'reason' => $e->getMessage()]);
                    }
                }
            }

            // Пароль уходит только в письмо и нигде не сохраняется в открытом виде.
            $email = $application->email;
            DB::afterCommit(fn () => Mail::to($email)->send(new TemporaryPasswordMail($user->name, $email, $password)));

            $this->audit->log('volunteer_application.approved', $application, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id], $admin);

            return ['user' => $user, 'warning' => $warning];
        });
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): void
    {
        DB::transaction(function () use ($application, $admin, $reason) {
            $application = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== ApplicationStatus::Pending) {
                throw new BusinessRuleException(__('messages.application_reviewed', ['id' => $application->id]));
            }
            $application->status = ApplicationStatus::Rejected;
            $application->reject_reason = $reason;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->save();

            $name = $application->full_name;
            $email = $application->email;
            DB::afterCommit(fn () => Mail::to($email)->send(new VolunteerRejectedMail($name, $reason)));
            $this->audit->log('volunteer_application.rejected', $application, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $admin);
        });
    }
}
