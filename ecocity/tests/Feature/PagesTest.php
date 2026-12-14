<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Дымовые проверки страниц по ролям, профиля и контрольных сценариев Приложения В. */
class PagesTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        foreach (['/', '/about', '/events', '/volunteer', '/login', '/register', '/events/'.$this->event(1)->id] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="ru"', false)->assertSee('Перейти к содержимому');
        }
        $this->get('/sitemap.xml')->assertOk()->assertSee('/events/'.$this->event(1)->id)->assertDontSee('/events/'.$this->event(7)->id.'<');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:')->assertSee('Disallow: /audit');
        $this->get('/events?page=1')->assertSee('<link rel="canonical" href="'.url('/events').'">', false);
    }

    public function test_user_and_admin_pages_render(): void
    {
        $user = $this->user(1);
        foreach (['/', '/teams', '/teams/'.$this->team('Зелёный патруль')->id, '/profile', '/profile/password', '/notifications', '/events/'.$this->event(3)->id] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
        $admin = $this->admin();
        foreach (['/users', '/users?q=8701&sort=name', '/applications', '/reports', '/reports/events/'.$this->event(5)->id, '/audit', '/events/new',
            '/events/'.$this->event(5)->id, '/events/'.$this->event(1)->id.'/edit', '/teams?disbanded=1'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/users/export.csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($admin)->get('/reports/events/'.$this->event(5)->id.'.csv')->assertOk();
    }

    /** Сценарий 9: user05 не входил в снимок мероприятия №5. */
    public function test_profile_history_uses_snapshot(): void
    {
        $this->actingAs($this->user(5))->get('/profile')->assertOk()->assertDontSee('Весенняя уборка набережной');
        $this->actingAs($this->user(19))->get('/profile')->assertSee('Весенняя уборка набережной')->assertSee('Отсутствовал');
        $this->actingAs($this->user(13))->get('/profile')->assertSee('Присутствовал');
    }

    public function test_header_counters_and_notifications(): void
    {
        $user = $this->user(1);
        $this->actingAs($user)->get('/')->assertSee('непрочитанных: 2');
        $foreign = \DB::table('notifications')->where('notifiable_id', '!=', $user->id)->value('id');
        if ($foreign) {
            $this->actingAs($user)->post('/notifications/'.$foreign.'/read')->assertNotFound();
        }
        $this->actingAs($user)->post('/notifications/read-all')->assertSessionHas('success');
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->actingAs($this->admin())->get('/')->assertSee('на рассмотрении: 3');
    }

    public function test_stats_block(): void
    {
        // 29 незаблокированных пользователей, 6 активных команд, 1 завершённое мероприятие, 10 присутствовавших
        $this->get('/')->assertSeeInOrder(['Волонтёров на платформе', '29', 'Активных команд', '6', 'Проведённых мероприятий', '1', 'Участий волонтёров', '10']);
    }

    public function test_users_search_by_phone_in_any_format(): void
    {
        $phone = $this->user(3)->phone; // +7701xxxxxxx
        $formatted = fmt_phone($phone);
        $eight = '8'.substr($phone, 2);
        $this->actingAs($this->admin())->get('/users?q='.urlencode($formatted))->assertSee($this->user(3)->email);
        $this->actingAs($this->admin())->get('/users?q='.$eight)->assertSee($this->user(3)->email);
    }
}
