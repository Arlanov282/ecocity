<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Создание, редактирование (с оптимистической блокировкой) и удаление мероприятий. */
class EventService
{
    public function __construct(
        private ImageService $images,
        private EventRegistrationService $registrations,
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    public function create(array $data, ?UploadedFile $image, User $admin): Event
    {
        $imageName = $image ? $this->images->store($image) : null;

        try {
            return DB::transaction(function () use ($data, $imageName, $admin) {
                $event = new Event($data);
                $event->status = EventStatus::Draft;
                $event->version = 1;
                $event->image = $imageName;
                $event->created_by = $admin->id;
                $event->save();

                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'from_status' => null,
                    'to_status' => EventStatus::Draft->value,
                    'user_id' => $admin->id,
                    'comment' => 'Создание мероприятия',
                ]);
                $this->audit->log('event.created', $event, [], $event->only(['title', 'direction_id', 'starts_at', 'ends_at', 'address', 'capacity']), $admin);

                return $event;
            });
        } catch (Throwable $e) {
            $this->images->delete($imageName);
            throw $e;
        }
    }

    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage, User $admin): Event
    {
        $newImage = $image ? $this->images->store($image) : null;

        try {
            return DB::transaction(function () use ($event, $data, $version, $newImage, $removeImage, $admin) {
                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                // Оптимистическая блокировка: форма открыта на устаревшей версии.
                if ($event->version !== $version) {
                    throw new BusinessRuleException(__('messages.optimistic_lock'));
                }

                $status = $event->status;
                $oldCapacity = $event->capacity;
                $event->fill($data);

                $locked = [EventStatus::Closed, EventStatus::Completed, EventStatus::Cancelled];
                if (in_array($status, $locked, true) && $event->isDirty(['starts_at', 'ends_at', 'capacity'])) {
                    throw new BusinessRuleException(__('messages.event_locked_fields', ['status' => $status->label()]));
                }
                if (in_array($status, [EventStatus::Open, EventStatus::Closed], true)) {
                    $occupied = $this->registrations->occupiedSeats($event->id);
                    if ($event->capacity < $occupied) {
                        throw new BusinessRuleException(__('messages.capacity_below_occupied', ['occupied' => $occupied]));
                    }
                }

                $placeChanged = $event->isDirty(['starts_at', 'ends_at', 'address']);
                $oldImage = $event->image;
                if ($newImage) {
                    $event->image = $newImage;
                } elseif ($removeImage) {
                    $event->image = null;
                }

                [$old, $new] = $this->audit->diff($event);
                $event->version++;
                $event->save();

                if ($placeChanged && in_array($status, [EventStatus::Open, EventStatus::Closed], true)) {
                    $this->notifyPlaceChanged($event);
                }
                if ($status === EventStatus::Open && $event->capacity > $oldCapacity) {
                    $this->registrations->processWaitlist($event);
                }
                if ($old) {
                    $this->audit->log('event.updated', $event, $old, $new, $admin);
                }
                if ($oldImage && $oldImage !== $event->image) {
                    DB::afterCommit(fn () => $this->images->delete($oldImage));
                }

                return $event;
            });
        } catch (Throwable $e) {
            $this->images->delete($newImage);
            throw $e;
        }
    }

    public function delete(Event $event, User $admin): void
    {
        DB::transaction(function () use ($event, $admin) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status !== EventStatus::Draft) {
                throw new BusinessRuleException(__('messages.event_delete_draft_only'));
            }
            $image = $event->image;
            $this->audit->log('event.deleted', $event, $event->only(['title', 'starts_at']), [], $admin);
            $event->delete();
            DB::afterCommit(fn () => $this->images->delete($image));
        });
    }

    private function notifyPlaceChanged(Event $event): void
    {
        $userIds = DB::table('registration_members as rm')
            ->join('event_registrations as r', 'r.id', '=', 'rm.event_registration_id')
            ->where('r.event_id', $event->id)->where('r.status', RegistrationStatus::Confirmed->value)
            ->pluck('rm.user_id');
        $this->notifier->users(User::whereIn('id', $userIds)->get(), 'event_changed',
            "Изменены дата, время или адрес мероприятия «{$event->title}»: ".fmt_dt($event->starts_at).', '.$event->address.'.',
            route('events.show', $event));
    }
}
