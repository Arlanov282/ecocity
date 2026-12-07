<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptainRequest extends FormRequest
{
    protected $dontFlash = ['password'];

    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'password' => ['required', 'string'],
        ];
    }
}
