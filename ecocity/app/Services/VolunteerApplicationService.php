<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\TemporaryPasswordMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VolunteerApplicationService
{
    public function __construct(
        private TeamMembershipService $teams,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    public function submit(array $data, string $ip): VolunteerApplication
    {
        return DB::transaction(function () use ($data, $ip) {
            $application = new VolunteerApplication([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'format' => $data['format'],
                // при индивидуальном формате название команды игнорируется и не сохраняется
                'team_name' => $data['format'] === ParticipationFormat::Team->value ? Team::normalizeName($data['team_name']) : null,
                'direction_id' => $data['direction_id'],
                'time_slots' => array_values($data['time_slots']),
                'comment' => $data['comment'] ?? null,
            ]);
            $application->status = VolunteerApplicationStatus::Pending;
            $application->consent_at = now();
            $application->ip_address = $ip;
            $application->save();

            $this->audit->log('volunteer_application.created', $application, [], ['email' => $application->email, 'format' => $application->format->value], false);
            $this->notifier->send(
                $this->notifier->admins(),
                'volunteer_application',
                "Новая заявка волонтёра №{$application->id}: {$application->full_name}.",
                route('applications.index'),
            );

            return $application;
        });
    }

    /**
     * Одобрение в одной транзакции: пользователь с временным паролем, письмо, заявка в команду.
     *
     * @return array{user: User, warnings: list<string>, notes: list<string>}
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $password = $this->temporaryPassword();

        $result = DB::transaction(function () use ($application, $admin, $password) {
            $application = $this->lockPending($application);

            $exists = User::where('email', $application->email)->orWhere('phone', $application->phone)->exists();
            if ($exists) {
                throw BusinessRuleException::trans('volunteer_user_exists', ['email' => $application->email, 'phone' => fmt_phone($application->phone)]);
            }

            $user = new User([
                'name' => $application->full_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'password' => $password,
            ]);
            $user->role = UserRole::User;
            $user->must_change_password = true;
            $user->save();

            $application->status = VolunteerApplicationStatus::Approved;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->user_id = $user->id;
            $application->save();

            $warnings = [];
            $notes = [];
            if ($application->format === ParticipationFormat::Team) {
                $key = mb_strtolower(Team::normalizeName($application->team_name));
                $team = Team::active()->where('active_name_key', $key)->first();
                if ($team) {
                    try {
                        DB::transaction(fn () => $this->teams->createRequest($team, $user));
                        $notes[] = __('messages.volunteer_team_request_created', ['team' => $team->name]);
                    } catch (BusinessRuleException $e) {
                        $warnings[] = __('messages.volunteer_team_request_failed', ['team' => $team->name, 'reason' => $e->getMessage()]);
                    }
                } else {
                    $warnings[] = __('messages.volunteer_team_not_found', ['team' => $application->team_name]);
                }
            }

            $this->audit->log('volunteer_application.approved', $application, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id], $admin);

            // Письмо уходит только после фиксации транзакции; пароль нигде не сохраняется в открытом виде
            DB::afterCommit(fn () => Mail::to($user->email)->send(new TemporaryPasswordMail($user->name, $user->email, $password)));

            return ['user' => $user, 'warnings' => $warnings, 'notes' => $notes];
        });

        return $result;
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): VolunteerApplication
    {
        return DB::transaction(function () use ($application, $admin, $reason) {
            $application = $this->lockPending($application);
            $application->status = VolunteerApplicationStatus::Rejected;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->reject_reason = $reason;
            $application->save();

            $this->audit->log('volunteer_application.rejected', $application, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $admin);
            DB::afterCommit(fn () => Mail::to($application->email)->send(new VolunteerRejectedMail($application->full_name, $reason)));

            return $application;
        });
    }

    /** Блокировка строки заявки защищает от двойной обработки, в том числе двумя администраторами одновременно. */
    private function lockPending(VolunteerApplication $application): VolunteerApplication
    {
        $application = VolunteerApplication::lockForUpdate()->findOrFail($application->id);
        if ($application->status !== VolunteerApplicationStatus::Pending) {
            throw BusinessRuleException::trans('application_already_reviewed', ['id' => $application->id]);
        }

        return $application;
    }

    /** 12 символов, минимум одна буква и одна цифра. */
    private function temporaryPassword(): string
    {
        do {
            $password = Str::password(12, symbols: false);
        } while (! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }
}
