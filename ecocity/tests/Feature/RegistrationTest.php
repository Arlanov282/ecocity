<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;

class RegistrationTest extends EcoTestCase
{
    /** 7. При недостатке мест регистрация не подтверждается; места считаются по людям. */
    public function test_not_enough_seats_and_seats_counted_by_people(): void
    {
        $event = $this->event(3); // лимит 10, «Эко-десант» (8) подтверждена
        $service = app(EventRegistrationService::class);
        $this->assertSame(8, $service->occupiedSeats($event->id));

        $this->actingAs($this->u(21)) // капитан «Листопада» (3 чел.)
            ->post("/events/{$event->id}/registrations")
            ->assertSessionHas('error', __('messages.not_enough_seats', ['required' => 3, 'available' => 2]));

        $this->assertDatabaseMissing('event_registrations', ['event_id' => $event->id, 'team_id' => $this->team('Листопад')->id]);
        $this->assertSame(8, $service->occupiedSeats($event->id));
    }

    /** 8. Регистрация на пересекающиеся по времени мероприятия отклоняется. */
    public function test_time_overlap_is_rejected(): void
    {
        $this->actingAs($this->u(1))
            ->post('/events/'.$this->event(2)->id.'/registrations')
            ->assertSessionHas('error', __('messages.time_overlap', ['team' => 'Зелёный патруль', 'event' => self::EVENTS[1]]));
    }

    /** 9. Регистрация команды меньше min_team_size отклоняется. */
    public function test_team_smaller_than_min_size_is_rejected(): void
    {
        $this->actingAs($this->u(26))
            ->post('/events/'.$this->event(1)->id.'/registrations')
            ->assertSessionHas('error', __('messages.min_members', ['min' => 2]));
    }

    public function test_min_team_size_is_read_from_config(): void
    {
        config(['ecocity.min_team_size' => 4]);
        $this->actingAs($this->u(21)) // «Листопад», 3 человека
            ->post('/events/'.$this->event(2)->id.'/registrations')
            ->assertSessionHas('error', __('messages.min_members', ['min' => 4]));
    }

    /** 10. Регистрация после окончания периода отклоняется при статусе «Регистрация открыта» (без планировщика). */
    public function test_registration_after_period_end_is_rejected_without_scheduler(): void
    {
        $event = $this->makeEvent(EventStatus::Open, ['registration_ends_at' => now()->subHour()]);

        $this->actingAs($this->u(6))
            ->post("/events/{$event->id}/registrations")
            ->assertSessionHas('error', __('messages.registration_closed', ['event' => $event->title]));

        $this->assertSame(0, EventRegistration::where('event_id', $event->id)->count());
    }

    /** 11. Отмена регистрации подтверждает подходящие команды из листа ожидания, неподходящие сохраняют позицию. */
    public function test_cancellation_processes_waitlist_fifo(): void
    {
        $event = $this->makeEvent(EventStatus::Open, ['capacity' => 11]);
        $service = app(EventRegistrationService::class);

        $gardeners = $service->register($event, $this->team('Городские садовники'), $this->u(24)); // 2
        $service->register($event, $this->team('Эко-десант'), $this->u(13));                       // 8 → занято 10
        $shore = $service->register($event, $this->team('Чистый берег'), $this->u(6), toWaitlist: true);  // 7 → очередь №1
        $leaf = $service->register($event, $this->team('Листопад'), $this->u(21), toWaitlist: true);       // 3 → очередь №2
        $this->assertSame(RegistrationStatus::Waitlist, $shore->status);
        $this->assertSame(RegistrationStatus::Waitlist, $leaf->status);

        // Освобождается 2 места → свободно 3: «Чистый берег» (7) не помещается, «Листопад» (3) — подтверждается.
        $this->actingAs($this->u(24))->delete("/registrations/{$gardeners->id}")->assertSessionHas('success');

        $this->assertSame(RegistrationStatus::Confirmed, $leaf->fresh()->status);
        $this->assertSame(RegistrationStatus::Waitlist, $shore->fresh()->status);
        $this->assertSame(1, $shore->fresh()->waitlistPosition());
        $this->assertSame(11, $service->occupiedSeats($event->id));
    }

    public function test_cancel_on_event_3_confirms_green_patrol(): void
    {
        $event = $this->event(3);
        $registration = EventRegistration::where('event_id', $event->id)->where('team_id', $this->team('Эко-десант')->id)->firstOrFail();

        $this->actingAs($this->u(13))->delete("/registrations/{$registration->id}")->assertSessionHas('success');

        $green = EventRegistration::where('event_id', $event->id)->where('team_id', $this->team('Зелёный патруль')->id)->firstOrFail();
        $this->assertSame(RegistrationStatus::Confirmed, $green->status);
        $this->assertSame(1, $this->u(2)->unreadNotifications()->count());
    }
}
