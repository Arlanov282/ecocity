<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        $team = $this->route('team');

        return [
            'user_id' => ['required', 'integer', Rule::exists('team_memberships', 'user_id')->where('team_id', $team->id)->whereNull('left_at')],
            // Подтверждение текущим паролем капитана
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }
}
