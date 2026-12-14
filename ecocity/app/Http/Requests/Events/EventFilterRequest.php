<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:date,free'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->replace(array_diff_key($this->all(), $validator->errors()->messages()));
    }
}
