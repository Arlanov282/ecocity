<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Общие правила для /register, /volunteer и профиля: email, телефон, пароль.
 * Вынесены в трейт, чтобы не дублировать их в разных Form Request.
 */
trait ContactRules
{
    /** Нормализация до валидации: email — обрезка и нижний регистр, телефон — +77011234567. */
    protected function normalizeContacts(): void
    {
        $data = [];
        if ($this->has('email')) {
            $data['email'] = mb_strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('phone')) {
            $raw = (string) $this->input('phone');
            $data['phone'] = Phone::normalize($raw) ?? $raw;
        }
        $this->merge($data);
    }

    protected function emailRules(?int $ignoreUserId = null, bool $unique = true): array
    {
        $rules = ['required', 'string', 'max:191', 'email:rfc'];
        if ($unique) {
            $rules[] = Rule::unique('users', 'email')->ignore($ignoreUserId);
        }

        return $rules;
    }

    protected function phoneRules(?int $ignoreUserId = null, bool $unique = true): array
    {
        $rules = ['required', 'string', 'regex:/^\+7\d{10}$/'];
        if ($unique) {
            $rules[] = Rule::unique('users', 'phone')->ignore($ignoreUserId);
        }

        return $rules;
    }

    protected function newPasswordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()];
    }
}
