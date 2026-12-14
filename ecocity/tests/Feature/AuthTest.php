<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    /** 1. Регистрация с существующим email (в другом регистре) отклоняется. */
    public function test_registration_with_existing_email_in_other_case_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Новый Пользователь',
            'phone' => '+7 (777) 555-44-33',
            'email' => '  USER01@EcoCity.WSK ',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email' => __('messages.email_taken')]);
        $this->assertSame(1, User::where('email', 'user01@ecocity.wsk')->count());
        $this->assertGuest();
    }

    public static function phoneFormats(): array
    {
        return [
            'с кодом и скобками' => ['+7 (701) 123-45-67'],
            'через 8' => ['87011234567'],
            'с пробелами' => ['7 701 123 45 67'],
            'слитно' => ['+77011234567'],
        ];
    }

    /** 2. Телефон в разных форматах сохраняется в нормализованном виде. */
    #[DataProvider('phoneFormats')]
    public function test_phone_in_any_format_is_stored_normalized(string $phone): void
    {
        $this->post('/register', [
            'name' => 'Тест Телефон',
            'phone' => $phone,
            'email' => 'phone.test@example.kz',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/teams');

        $this->assertDatabaseHas('users', ['email' => 'phone.test@example.kz', 'phone' => '+77011234567']);
        $this->assertAuthenticated();
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        $this->post('/login', ['email' => 'user30@ecocity.wsk', 'password' => 'userpass1'])
            ->assertSessionHasErrors(['email' => __('messages.user_blocked')]);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_max_attempts(): void
    {
        config(['ecocity.login_max_attempts' => 2]);
        for ($i = 0; $i < 2; $i++) {
            $this->post('/login', ['email' => 'user02@ecocity.wsk', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => __('messages.login_failed')]);
        }
        $response = $this->post('/login', ['email' => 'user02@ecocity.wsk', 'password' => 'userpass1']);
        $this->assertStringStartsWith('Слишком много попыток входа. Повторите через', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_get_logout_returns_405(): void
    {
        $this->actingAs($this->user(1))->get('/logout')->assertStatus(405);
    }

    public function test_user_from_application_must_change_password_first(): void
    {
        $user = $this->user(2);
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get('/teams')->assertRedirect('/profile/password');
        $this->actingAs($user)->get('/profile/password')->assertOk();
    }
}
