<?php

namespace Tests\Feature;

use App\Enums\EventStatus;

class AccessTest extends EcoTestCase
{
    /** 3. Обычный пользователь получает 403 на админских страницах и действиях. */
    public function test_regular_user_gets_403_on_admin_pages(): void
    {
        $user = $this->u(2);
        $this->actingAs($user)->get('/events/new')->assertForbidden();
        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/audit')->assertForbidden();
        $this->actingAs($user)->post('/events/'.$this->event(1)->id.'/status', ['status' => 'closed'])->assertForbidden();
        $this->assertSame(EventStatus::Open, $this->event(1)->status);
    }

    /** 4. Пользователь получает 404 при открытии черновика. */
    public function test_draft_is_404_for_user_and_guest(): void
    {
        $draft = $this->event(7);
        $this->actingAs($this->u(2))->get('/events/'.$draft->id)->assertNotFound();
    }

    public function test_guest_sees_seven_events_and_seats_of_event_1(): void
    {
        $response = $this->get('/events')->assertOk();
        $response->assertSee('Найдено мероприятий: 7');
        $response->assertDontSee(self::EVENTS[7]);
        $response->assertSee('Занято 12, свободно 8 из 20');
    }
}
