<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Support\DateTimeHelper;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;

class EventStatusTest extends EcoTestCase
{
    public static function invalidTransitions(): array
    {
        $cases = [];
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if (! $from->canTransitionTo($to)) {
                    $cases["{$from->value} → {$to->value}"] = [$from->value, $to->value];
                }
            }
        }

        return $cases;
    }

    /** 5. Каждый недопустимый переход статуса отклоняется. */
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected(string $from, string $to): void
    {
        $event = $this->makeEvent(EventStatus::from($from));

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['status' => $to, 'comment' => 'Причина изменения статуса'])
            ->assertSessionHas('error', __('messages.invalid_transition', [
                'from' => EventStatus::from($from)->label(),
                'to' => EventStatus::from($to)->label(),
            ]));

        $this->assertSame($from, $event->fresh()->status->value);
    }

    /** 6. Перевод в «Завершено» до окончания мероприятия отклоняется. */
    public function test_complete_before_end_is_rejected(): void
    {
        $event = $this->event(4); // «Регистрация закрыта», проведение D+2

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error', __('messages.transition_complete_early'));

        $this->assertSame(EventStatus::Closed, $event->fresh()->status);
    }

    /** 18. Отмена мероприятия меняет статус всех регистраций и ставит письма в очередь. */
    public function test_cancel_event_cancels_registrations_and_queues_mails(): void
    {
        Queue::fake();
        $event = $this->event(1);

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'Штормовое предупреждение в городе'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(EventStatus::Cancelled, $event->fresh()->status);
        $this->assertSame(0, EventRegistration::where('event_id', $event->id)->whereIn('status', RegistrationStatus::activeValues())->count());
        $this->assertSame(2, EventRegistration::where('event_id', $event->id)->where('status', 'cancelled_by_event')->count());
        // 5 участников «Зелёного патруля» + 7 «Чистого берега».
        Queue::assertPushed(SendQueuedMailable::class, 12);
    }

    public function test_return_from_cancelled_is_rejected(): void
    {
        $event = $this->event(6);
        $this->actingAs($this->admin())->post("/events/{$event->id}/status", ['status' => 'open'])
            ->assertSessionHas('error', __('messages.invalid_transition', ['from' => 'Отменено', 'to' => 'Регистрация открыта']));
    }

    /** 20. events:close-registrations закрывает регистрацию, лист ожидания истекает; повторный запуск ничего не меняет. */
    public function test_close_registrations_command_is_idempotent(): void
    {
        $event = $this->makeEvent(EventStatus::Open, ['registration_ends_at' => now()->subMinute()]);
        $registration = new EventRegistration(['event_id' => $event->id, 'team_id' => Team::where('name', 'Листопад')->value('id'), 'team_size' => 3]);
        $registration->forceFill(['status' => RegistrationStatus::Waitlist, 'waitlisted_at' => now()->subHour()])->save();

        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 1')->assertExitCode(0);

        $this->assertSame(EventStatus::Closed, $event->fresh()->status);
        $this->assertSame(RegistrationStatus::WaitlistExpired, $registration->fresh()->status);
        $history = $event->statusHistories()->count();
        $this->assertNull($event->statusHistories()->latest('id')->first()->user_id); // «Система»

        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 0')->assertExitCode(0);
        $this->assertSame($history, $event->statusHistories()->count());
    }

    /** 19. Оптимистическая блокировка: устаревшая версия формы не перезаписывает изменения. */
    public function test_optimistic_lock_rejects_stale_version(): void
    {
        $event = $this->event(3);
        $admin = $this->admin();
        $form = fn (string $title, int $version) => [
            'title' => $title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => DateTimeHelper::input($event->starts_at),
            'ends_at' => DateTimeHelper::input($event->ends_at),
            'address' => $event->address,
            'capacity' => $event->capacity,
            'registration_starts_at' => DateTimeHelper::input($event->registration_starts_at),
            'registration_ends_at' => DateTimeHelper::input($event->registration_ends_at),
            'version' => $version,
        ];
        $version = $event->version;

        // Первая вкладка сохраняет успешно.
        $this->actingAs($admin)->put("/events/{$event->id}", $form('Чистые улицы — первая вкладка', $version))
            ->assertSessionHasNoErrors()->assertSessionMissing('error');
        // Вторая вкладка открыта на старой версии.
        $this->actingAs($admin)->put("/events/{$event->id}", $form('Чистые улицы — вторая вкладка', $version))
            ->assertSessionHas('error', __('messages.optimistic_lock'));

        $this->assertSame('Чистые улицы — первая вкладка', $event->fresh()->title);
    }
}
