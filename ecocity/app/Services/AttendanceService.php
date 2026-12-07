<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Отметка присутствия участников завершённого мероприятия (раздел 8.6). */
class AttendanceService
{
    public function __construct(private AuditLogger $audit, private StatsService $stats) {}

    public function canEdit(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lte($event->ends_at->copy()->addDays((int) config('ecocity.attendance_edit_days')));
    }

    /** @param list<int> $attendedMemberIds  id строк registration_members */
    public function save(Event $event, array $attendedMemberIds, User $admin): void
    {
        if ($event->status !== EventStatus::Completed) {
            throw new BusinessRuleException(__('messages.attendance_not_completed'));
        }
        if (! $this->canEdit($event)) {
            throw new BusinessRuleException(__('messages.attendance_closed', ['days' => config('ecocity.attendance_edit_days')]));
        }

        DB::transaction(function () use ($event, $attendedMemberIds, $admin) {
            $members = RegistrationMember::whereHas('registration', fn ($q) => $q
                ->where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed->value))
                ->lockForUpdate()->get();

            $ids = array_map('intval', $attendedMemberIds);
            $present = $members->whereIn('id', $ids)->pluck('id');
            $absent = $members->whereNotIn('id', $ids)->pluck('id');

            RegistrationMember::whereIn('id', $present)->update(['attended' => true, 'updated_at' => now()]);
            RegistrationMember::whereIn('id', $absent)->update(['attended' => false, 'updated_at' => now()]);

            $this->audit->log('event.attendance_saved', $event, [], ['present' => $present->count(), 'absent' => $absent->count()], $admin);
            DB::afterCommit(fn () => $this->stats->forget());
        });
        $this->stats->forget();
    }
}
