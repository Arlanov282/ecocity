<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccessTest extends TestCase
{
    /** 3. Обычный пользователь получает 403 на /events/new, /users, /audit и при POST смены статуса. */
    public function test_regular_user_gets_403_on_admin_functions(): void
    {
        $user = $this->user(2);

        $this->actingAs($user)->get('/events/new')->assertForbidden();
        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/audit')->assertForbidden();
        $this->actingAs($user)->post('/events/'.$this->event(1)->id.'/status', ['status' => 'closed'])->assertForbidden();
        $this->assertSame('open', $this->event(1)->status->value);
    }

    public function test_guest_is_redirected_to_login_and_back(): void
    {
        $this->get('/teams')->assertRedirect('/login');
        $this->post('/login', ['email' => 'user02@ecocity.wsk', 'password' => 'userpass1'])->assertRedirect('/teams');
    }

    /** 4. Пользователь получает 404 при открытии черновика. */
    public function test_user_gets_404_on_draft_event(): void
    {
        $draft = $this->event(7);
        $this->actingAs($this->user(2))->get('/events/'.$draft->id)->assertNotFound();
        $this->get('/events/'.$draft->id)->assertNotFound();
        $this->actingAs($this->admin())->get('/events/'.$draft->id)->assertOk();
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_events_list_for_guest(): void
    {
        $this->get('/events')
            ->assertOk()
            ->assertSee('Найдено мероприятий: 7')
            ->assertSee('Занято 12, свободно 8 из 20')
            ->assertDontSee('Озеленение школьного двора');
    }
}
