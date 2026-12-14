<?php

namespace App\Http\Requests\Teams;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class TeamFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'free' => ['nullable', 'boolean'],
            'disbanded' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:name,-name,members,-members'],
        ];
    }

    /** Некорректные параметры фильтра не приводят к ошибке — они просто игнорируются. */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace(array_diff_key($this->all(), $validator->errors()->messages()));
    }
}
