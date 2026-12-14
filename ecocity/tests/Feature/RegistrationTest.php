<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Services\EventRegistrationService;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    private function registerAs(int $captain, int $eventNumber)
    {
        $event = $this->event($eventNumber);

        return $this->actingAs($this->user($captain))->from('/events/'.$event->id)->post('/events/'.$event->id.'/registrations');
    }

    /** 7. Регистрация при недостатке мест не подтверждается; занятые места считаются по людям. */
    public function test_registration_is_not_confirmed_without_enough_seats(): void
    {
        $event = $this->event(3); // лимит 10, «Эко-десант» — 8 человек
        $this->assertSame(8, $event->occupiedSeats(), 'занятые места считаются по людям, а не по командам');
        $this->assertSame(2, $event->freeSeats());

        $this->registerAs(21, 3) // «Листопад», 3 человека
            ->assertSessionHas('error', __('messages.not_enough_seats', ['required' => 3, 'available' => 2]));

        $this->assertNull(Registration::where('event_id', $event->id)->where('team_id', $this->team('Листопад')->id)->first());

        // Отдельным действием — лист ожидания
        $this->actingAs($this->user(21))->post('/events/'.$event->id.'/waitlist')->assertSessionHas('success');
        $this->assertSame(RegistrationStatus::Waitlist, Registration::where('event_id', $event->id)->where('team_id', $this->team('Листопад')->id)->first()->status);
        $this->assertSame(8, $event->fresh()->occupiedSeats());
    }

    public function test_registration_is_confirmed_when_seats_are_enough(): void
    {
        $this->registerAs(24, 1)->assertSessionHas('success'); // «Городские садовники» (2) на №1
        $this->assertSame(14, $this->event(1)->occupiedSeats());
    }

    /** 8. Регистрация на пересекающиеся по времени мероприятия отклоняется. */
    public function test_overlapping_registration_is_rejected(): void
    {
        $this->registerAs(1, 2)->assertSessionHas('error', __('messages.time_overlap', [
            'team' => 'Зелёный патруль', 'event' => 'Субботник в Центральном парке',
        ]));
    }

    /** 9. Регистрация команды меньше min_team_size отклоняется (значение читается из конфига). */
    public function test_small_team_is_rejected(): void
    {
        $this->registerAs(26, 1)->assertSessionHas('error', __('messages.team_too_small', ['min' => 2]));

        config(['ecocity.min_team_size' => 4]);
        $this->registerAs(21, 2)->assertSessionHas('error', __('messages.team_too_small', ['min' => 4]));
    }

    /** 10. Регистрация после окончания периода регистрации отклоняется без запуска планировщика. */
    public function test_registration_after_period_is_rejected_without_scheduler(): void
    {
        $event = $this->event(2);
        $event->forceFill(['registration_ends_at' => now()->subMinute()])->save();
        $this->assertSame('open', $event->fresh()->status->value);

        $this->registerAs(24, 2)->assertSessionHas('error', __('messages.registration_closed', ['event' => $event->title]));
        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
    }

    public function test_registration_not_started_yet(): void
    {
        $event = $this->event(8);
        $response = $this->registerAs(24, 8);
        $this->assertStringStartsWith('Регистрация на мероприятие «Уборка лесопарка» начнётся', session('error'));
        $this->actingAs($this->user(24))->get('/events/'.$event->id)->assertSee('Регистрация начнётся');
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $this->registerAs(1, 1)->assertSessionHas('error', __('messages.already_registered', ['team' => 'Зелёный патруль']));
    }

    public function test_only_captain_can_register(): void
    {
        $this->registerAs(2, 2)->assertForbidden();
    }

    /** 11. Отмена регистрации подтверждает подходящие команды из листа ожидания с сохранением позиции неподходящих. */
    public function test_cancel_confirms_fitting_waitlist_teams_and_keeps_position_of_others(): void
    {
        $event = $this->event(3); // лимит 10; «Эко-десант» (8) подтверждён, «Зелёный патруль» (5) — 1-й в листе ожидания
        $this->actingAs($this->user(6))->post('/events/'.$event->id.'/waitlist')->assertSessionHas('success');  // «Чистый берег» (7) — 2-й
        $this->actingAs($this->user(21))->post('/events/'.$event->id.'/waitlist')->assertSessionHas('success'); // «Листопад» (3) — 3-й

        $ed = Registration::where('event_id', $event->id)->where('team_id', $this->team('Эко-десант')->id)->first();
        $this->actingAs($this->user(13))->delete('/registrations/'.$ed->id)->assertSessionHas('success');

        $status = fn (string $team) => Registration::where('event_id', $event->id)->where('team_id', $this->team($team)->id)->latest('id')->first()->status;
        $this->assertSame(RegistrationStatus::CancelledByTeam, $status('Эко-десант'));
        $this->assertSame(RegistrationStatus::Confirmed, $status('Зелёный патруль'));   // 5 ≤ 10
        $this->assertSame(RegistrationStatus::Waitlist, $status('Чистый берег'));       // 7 > 5 — остаётся в очереди
        $this->assertSame(RegistrationStatus::Confirmed, $status('Листопад'));          // 3 ≤ 5
        $this->assertSame(8, $event->fresh()->occupiedSeats());

        // Неподходящая команда сохранила позицию и теперь первая в очереди
        $cb = Registration::where('event_id', $event->id)->where('team_id', $this->team('Чистый берег')->id)->first();
        $this->assertSame(1, app(EventRegistrationService::class)->waitlistPosition($cb));

        // Участники подтверждённой команды получили уведомления
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->user(3)->id]);
    }

    public function test_admin_can_exclude_team_with_reason(): void
    {
        $event = $this->event(4);
        $reg = Registration::where('event_id', $event->id)->where('team_id', $this->team('Листопад')->id)->first();

        $this->actingAs($this->admin())->post('/registrations/'.$reg->id.'/exclude', ['reason' => 'коротко'])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin())->post('/registrations/'.$reg->id.'/exclude', ['reason' => 'Нарушение правил техники безопасности'])->assertSessionHas('success');
        $this->assertSame(RegistrationStatus::ExcludedByAdmin, $reg->fresh()->status);
    }

    public function test_captain_cannot_cancel_when_registration_is_closed(): void
    {
        $reg = Registration::where('event_id', $this->event(4)->id)->where('team_id', $this->team('Листопад')->id)->first();
        $this->actingAs($this->user(21))->delete('/registrations/'.$reg->id)->assertSessionHas('error');
        $this->assertSame(RegistrationStatus::Confirmed, $reg->fresh()->status);
    }
}
