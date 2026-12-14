<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventStatusChange;
use App\Models\Registration;
use App\Notifications\EcoNotification;
use Tests\TestCase;

class CloseRegistrationsCommandTest extends TestCase
{
    /** 20. Команда закрывает регистрацию и переводит лист ожидания в «истёк»; повторный запуск ничего не меняет. */
    public function test_command_closes_registration_and_is_idempotent(): void
    {
        $event = $this->event(3);
        $event->forceFill(['registration_ends_at' => now()->subMinute()])->save();

        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 1')->assertSuccessful();

        $this->assertSame(EventStatus::Closed, $event->fresh()->status);
        $waitlist = Registration::where('event_id', $event->id)->where('team_id', $this->team('Зелёный патруль')->id)->first();
        $this->assertSame(RegistrationStatus::WaitlistExpired, $waitlist->status);
        $change = EventStatusChange::where('event_id', $event->id)->latest('id')->first();
        $this->assertNull($change->user_id);
        $this->assertSame('Система', $change->actorName());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->user(1)->id, 'type' => EcoNotification::class]);

        $historyCount = EventStatusChange::count();
        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 0')->assertSuccessful();
        $this->assertSame($historyCount, EventStatusChange::count());
    }
}
