<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Параметры фильтров административных списков (GET). Некорректные значения игнорируются.
 */
class FilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'team' => ['nullable', 'in:with,without'],
            'state' => ['nullable', 'in:active,blocked'],
            'sort' => ['nullable', 'in:name,-name,created,-created'],
            'user_id' => ['nullable', 'integer'],
            'object_type' => ['nullable', 'string', 'max:40'],
            'action' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->replace(array_diff_key($this->all(), $validator->errors()->messages()));
    }
}
