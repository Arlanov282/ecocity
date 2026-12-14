<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ручная аутентификация (без стартовых наборов): фасады Auth, Hash, RateLimiter.
 */
class AuthService
{
    public function __construct(private AuditLogger $audit) {}

    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role = UserRole::User;
            $user->save();
            $this->audit->log('auth.register', $user, [], ['email' => $user->email], $user);

            Auth::login($user);

            return $user;
        });
    }

    public function attempt(string $email, string $password, bool $remember, string $ip): void
    {
        $email = mb_strtolower(trim($email));
        $key = 'login:'.$email.'|'.$ip;
        $max = (int) config('ecocity.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                'email' => __('messages.login_throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 60);
            $this->audit->log('auth.login_failed', $user, [], ['email' => $email], $user ?? false, 'User', $user?->id);
            throw ValidationException::withMessages(['email' => __('messages.login_failed')]);
        }

        if ($user->is_blocked) {
            $this->audit->log('auth.login_failed', $user, [], ['email' => $email, 'reason' => 'blocked'], $user);
            throw ValidationException::withMessages(['email' => __('messages.user_blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        $this->audit->log('auth.login', $user, [], [], $user);
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            $this->audit->log('auth.logout', $user, [], [], $user);
        }
        Auth::logout();
    }

    /**
     * Смена пароля. Все другие сеансы пользователя завершаются: удаляются их записи в таблице sessions
     * (драйвер database), а токен «запомнить меня» пересоздаётся.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword) {
            $user->password = $newPassword;
            $user->must_change_password = false;
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
            $this->audit->log('auth.password_changed', $user, [], [], $user);
        });
        // Обновляем хеш пароля в текущей сессии, чтобы текущий сеанс остался активным
        session()->put('password_hash_'.Auth::getDefaultDriver(), $user->getAuthPassword());
    }
}
