<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ContactRules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ContactRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
        $this->normalizeContacts();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => $this->phoneRules(),
            'email' => $this->emailRules(),
            'password' => $this->newPasswordRules(),
        ];
    }
}
