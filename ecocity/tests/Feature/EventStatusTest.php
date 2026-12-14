<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Registration;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    public static function invalidTransitions(): array
    {
        // [номер мероприятия из Приложения А (его текущий статус), целевой статус]
        return [
            'черновик → закрыта' => [7, 'closed'],
            'черновик → завершено' => [7, 'completed'],
            'открыта → завершено' => [1, 'completed'],
            'закрыта → черновик' => [4, 'draft'],
            'завершено → открыта' => [5, 'open'],
            'завершено → отменено' => [5, 'cancelled'],
            'завершено → черновик' => [5, 'draft'],
            'отменено → открыта' => [6, 'open'],
            'отменено → закрыта' => [6, 'closed'],
            'отменено → черновик' => [6, 'draft'],
            'отменено → завершено' => [6, 'completed'],
        ];
    }

    /** 5. Каждый недопустимый переход статуса отклоняется. */
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected(int $n, string $to): void
    {
        $event = $this->event($n);
        $from = $event->status;

        $this->actingAs($this->admin())
            ->from('/events/'.$event->id)
            ->post('/events/'.$event->id.'/status', ['status' => $to, 'comment' => 'Проверка недопустимого перехода'])
            ->assertRedirect('/events/'.$event->id)
            ->assertSessionHas('error', __('messages.status_transition_invalid', ['from' => $from->label(), 'to' => EventStatus::from($to)->label()]));

        $this->assertSame($from, $event->fresh()->status);
    }

    /** 6. Перевод в «Завершено» до окончания мероприятия отклоняется. */
    public function test_complete_before_end_is_rejected(): void
    {
        $event = $this->event(4); // «Регистрация закрыта», проходит D+2
        $this->actingAs($this->admin())
            ->post('/events/'.$event->id.'/status', ['status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertSame(EventStatus::Closed, $event->fresh()->status);

        // После окончания — допустимо
        $event->forceFill(['starts_at' => now()->subHours(5), 'ends_at' => now()->subHour()])->save();
        $this->actingAs($this->admin())->post('/events/'.$event->id.'/status', ['status' => 'completed'])->assertSessionHas('success');
        $this->assertSame(EventStatus::Completed, $event->fresh()->status);
    }

    /** 18. Отмена мероприятия меняет статус всех регистраций и ставит письма в очередь. */
    public function test_cancel_event_cancels_registrations_and_queues_mail(): void
    {
        Queue::fake();
        $event = $this->event(1);

        $this->actingAs($this->admin())->post('/events/'.$event->id.'/status', [
            'status' => 'cancelled',
            'comment' => 'Неблагоприятный прогноз погоды',
        ])->assertSessionHas('success');

        $this->assertSame(EventStatus::Cancelled, $event->fresh()->status);
        $this->assertSame(0, Registration::where('event_id', $event->id)->whereIn('status', RegistrationStatus::activeValues())->count());
        $this->assertSame(2, Registration::where('event_id', $event->id)->where('status', RegistrationStatus::CancelledByEvent->value)->count());
        // 5 участников «Зелёного патруля» + 7 участников «Чистого берега»
        Queue::assertPushed(SendQueuedMailable::class, 12);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->user(6)->id]);
    }

    public function test_cancel_requires_reason(): void
    {
        $event = $this->event(1);
        $this->actingAs($this->admin())->post('/events/'.$event->id.'/status', ['status' => 'cancelled', 'comment' => 'кратко'])
            ->assertSessionHasErrors('comment');
        $this->assertSame(EventStatus::Open, $event->fresh()->status);
    }

    public function test_open_to_draft_only_without_registrations(): void
    {
        $this->actingAs($this->admin())->post('/events/'.$this->event(1)->id.'/status', ['status' => 'draft'])
            ->assertSessionHas('error', __('messages.event_has_registrations'));
        $this->actingAs($this->admin())->post('/events/'.$this->event(8)->id.'/status', ['status' => 'draft'])
            ->assertSessionHas('success');
        $this->assertSame(EventStatus::Draft, $this->event(8)->status);
    }

    public function test_status_change_is_logged_in_history_and_audit(): void
    {
        $event = $this->event(1);
        $this->actingAs($this->admin())->post('/events/'.$event->id.'/status', ['status' => 'closed']);
        $this->assertDatabaseHas('event_status_changes', ['event_id' => $event->id, 'from_status' => 'open', 'to_status' => 'closed', 'user_id' => $this->admin()->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'event.status_changed', 'object_type' => 'Event', 'object_id' => $event->id]);
        $this->assertNotNull(Registration::where('event_id', $event->id)->where('status', 'confirmed')->first()->snapshot_locked_at);
    }
}
