<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LocalTime;
use Tests\TestCase;

class OptimisticLockTest extends TestCase
{
    private function form($event, array $override = []): array
    {
        return array_merge([
            'title' => $event->title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => LocalTime::input($event->starts_at),
            'ends_at' => LocalTime::input($event->ends_at),
            'address' => $event->address,
            'capacity' => $event->capacity,
            'registration_starts_at' => LocalTime::input($event->registration_starts_at),
            'registration_ends_at' => LocalTime::input($event->registration_ends_at),
            'version' => $event->version,
        ], $override);
    }

    /** 19. Устаревшая версия формы не перезаписывает изменения. */
    public function test_stale_form_version_does_not_overwrite_changes(): void
    {
        $event = $this->event(3);
        $formA = $this->form($event, ['title' => 'Чистые улицы — вкладка 1']);
        $formB = $this->form($event, ['title' => 'Чистые улицы — вкладка 2']);

        $this->actingAs($this->admin())->put('/events/'.$event->id, $formA)->assertSessionHas('success');
        $this->actingAs($this->user(1)->isAdmin() ? $this->user(1) : User::where('email', 'admin2@ecocity.wsk')->first())
            ->from('/events/'.$event->id.'/edit')
            ->put('/events/'.$event->id, $formB)
            ->assertRedirect('/events/'.$event->id.'/edit')
            ->assertSessionHas('error', __('messages.optimistic_lock'))
            ->assertSessionHasInput('title', 'Чистые улицы — вкладка 2');

        $this->assertSame('Чистые улицы — вкладка 1', $event->fresh()->title);
        $this->assertSame($event->version + 1, $event->fresh()->version);
    }

    public function test_capacity_cannot_go_below_occupied_and_increase_processes_waitlist(): void
    {
        $event = $this->event(3); // занято 8, «Зелёный патруль» (5) в листе ожидания
        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->form($event, ['capacity' => 5]))
            ->assertSessionHas('error', __('messages.capacity_below_occupied', ['occupied' => 8]));

        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->form($event, ['capacity' => 13]))->assertSessionHas('success');
        $this->assertSame(13, $event->fresh()->occupiedSeats());
    }

    public function test_locked_fields_in_closed_status(): void
    {
        $event = $this->event(4);
        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->form($event, ['capacity' => 40]))
            ->assertSessionHas('error', __('messages.event_locked_fields'));
    }

    public function test_event_validation(): void
    {
        $event = $this->event(3);
        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->form($event, [
            'ends_at' => LocalTime::input($event->starts_at->addHours(13)),
            'description' => 'коротко',
        ]))->assertSessionHasErrors(['ends_at', 'description']);
    }
}
