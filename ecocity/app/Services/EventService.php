<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Создание, редактирование (с оптимистической блокировкой) и удаление мероприятий.
 */
class EventService
{
    private const LOCKED_STATUSES = [EventStatus::Closed, EventStatus::Completed, EventStatus::Cancelled];

    public function __construct(
        private ImageService $images,
        private EventRegistrationService $registrations,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    public function create(array $data, ?UploadedFile $image, User $admin): Event
    {
        $imageName = $image ? $this->images->storeEventImage($image) : null;
        try {
            return DB::transaction(function () use ($data, $imageName, $admin) {
                $event = new Event($this->attributes($data));
                $event->status = EventStatus::Draft;
                $event->image = $imageName;
                $event->version = 1;
                $event->created_by = $admin->id;
                $event->save();

                $event->statusChanges()->create(['from_status' => null, 'to_status' => EventStatus::Draft->value, 'user_id' => $admin->id, 'comment' => 'Создание']);
                $this->audit->log('event.created', $event, [], $this->snapshot($event), $admin);

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->deleteEventImage($imageName);
            throw $e;
        }
    }

    /**
     * Сохранение изменений. $version — версия записи на момент открытия формы.
     * Если запись изменилась (другим администратором или системой), изменения не сохраняются.
     */
    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage, User $admin): Event
    {
        $newImage = $image ? $this->images->storeEventImage($image) : null;
        $oldImageToDelete = null;

        try {
            $event = DB::transaction(function () use ($event, $data, $version, $newImage, $removeImage, $admin, &$oldImageToDelete) {
                $event = Event::lockForUpdate()->findOrFail($event->id);
                if ($event->version !== $version) {
                    throw BusinessRuleException::trans('optimistic_lock');
                }

                $attrs = $this->attributes($data);
                $before = $this->snapshot($event);

                if (in_array($event->status, self::LOCKED_STATUSES, true)) {
                    $changedLocked = ! $event->starts_at->equalTo($attrs['starts_at'])
                        || ! $event->ends_at->equalTo($attrs['ends_at'])
                        || $event->capacity !== (int) $attrs['capacity'];
                    if ($changedLocked) {
                        throw BusinessRuleException::trans('event_locked_fields');
                    }
                }
                if (in_array($event->status, [EventStatus::Open, EventStatus::Closed], true)) {
                    $occupied = $event->occupiedSeats();
                    if ((int) $attrs['capacity'] < $occupied) {
                        throw BusinessRuleException::trans('capacity_below_occupied', ['occupied' => $occupied]);
                    }
                }

                $capacityIncreased = (int) $attrs['capacity'] > $event->capacity;
                $event->fill($attrs);
                if ($newImage || $removeImage) {
                    $oldImageToDelete = $event->image;
                    $event->image = $newImage;
                }
                $event->version++;
                $event->save();

                [$old, $new] = $this->audit->diff($before, $this->snapshot($event));
                $this->audit->log('event.updated', $event, $old, $new, $admin);

                if ($capacityIncreased && $event->status === EventStatus::Open) {
                    $this->registrations->processWaitlist($event);
                }

                if (array_intersect(array_keys($new), ['starts_at', 'ends_at', 'address']) && $event->status !== EventStatus::Draft) {
                    $this->notifyScheduleChange($event);
                }

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->deleteEventImage($newImage);
            throw $e;
        }

        if ($oldImageToDelete && $oldImageToDelete !== $newImage) {
            $this->images->deleteEventImage($oldImageToDelete);
        }

        return $event;
    }

    public function delete(Event $event, User $admin): void
    {
        $image = DB::transaction(function () use ($event, $admin) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            if ($event->status !== EventStatus::Draft) {
                throw BusinessRuleException::trans('event_delete_only_draft');
            }
            $this->audit->log('event.deleted', $event, $this->snapshot($event), [], $admin);
            $image = $event->image;
            $event->delete();

            return $image;
        });
        $this->images->deleteEventImage($image);
    }

    private function attributes(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'direction_id' => (int) $data['direction_id'],
            'description' => $data['description'],
            'starts_at' => LocalTime::parse($data['starts_at']),
            'ends_at' => LocalTime::parse($data['ends_at']),
            'address' => trim($data['address']),
            'capacity' => (int) $data['capacity'],
            'registration_starts_at' => LocalTime::parse($data['registration_starts_at']),
            'registration_ends_at' => LocalTime::parse($data['registration_ends_at']),
        ];
    }

    private function snapshot(Event $event): array
    {
        return $event->only(['title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address', 'capacity', 'registration_starts_at', 'registration_ends_at', 'image']);
    }

    private function notifyScheduleChange(Event $event): void
    {
        $userIds = DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.event_id', $event->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->pluck('registration_members.user_id');
        $this->notifier->send(
            User::whereIn('id', $userIds)->get(),
            'event_changed',
            "Изменены дата, время или адрес мероприятия «{$event->title}»: ".LocalTime::format($event->starts_at).'–'.LocalTime::format($event->ends_at, 'H:i').", {$event->address}.",
            route('events.show', $event),
        );
    }
}
