<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ContactRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    use ContactRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => array_merge($this->newPasswordRules(), ['different:current_password']),
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'Новый пароль'];
    }
}
