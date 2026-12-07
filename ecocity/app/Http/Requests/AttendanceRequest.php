<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('attendance', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'present' => ['nullable', 'array'],
            'present.*' => ['integer'],
        ];
    }
}
