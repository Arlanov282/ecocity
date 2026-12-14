<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private AuditLogger $audit, private StatsService $stats) {}

    public function canEdit(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lessThanOrEqualTo($event->ends_at->addDays((int) config('ecocity.attendance_edit_days')));
    }

    /** Сохранение отметок одним запросом формы. $attendedIds — id записей registration_members с отметкой. */
    public function save(Event $event, array $attendedIds, User $admin): void
    {
        DB::transaction(function () use ($event, $attendedIds, $admin) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            if (! $this->canEdit($event)) {
                throw BusinessRuleException::trans('attendance_locked', ['days' => config('ecocity.attendance_edit_days')]);
            }
            $memberIds = RegistrationMember::query()
                ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
                ->where('registrations.event_id', $event->id)
                ->where('registrations.status', RegistrationStatus::Confirmed->value)
                ->pluck('registration_members.id');
            $attended = $memberIds->intersect(array_map('intval', $attendedIds));

            RegistrationMember::whereIn('id', $memberIds)->update(['attended' => false, 'attendance_marked_at' => now()]);
            RegistrationMember::whereIn('id', $attended)->update(['attended' => true]);

            $this->audit->log('event.attendance_saved', $event, [], ['attended' => $attended->count(), 'total' => $memberIds->count()], $admin);
            $this->stats->forget();
        });
    }
}
