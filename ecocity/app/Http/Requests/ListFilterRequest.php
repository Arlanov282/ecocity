<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Валидация GET-параметров фильтров списков. Некорректные значения
 * не ломают страницу: они просто отбрасываются (filters()).
 */
class ListFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'direction' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'max:30'],
            'dir' => ['nullable', 'in:asc,desc'],
            'team' => ['nullable', 'in:with,without'],
            'state' => ['nullable', 'in:active,blocked'],
            'disbanded' => ['nullable', 'boolean'],
            'user' => ['nullable', 'integer'],
            'type' => ['nullable', 'string', 'max:60'],
            'action' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** При ошибке GET-параметров не перенаправляем, а игнорируем неверные значения. */
    protected function failedValidation(Validator $validator): void
    {
        foreach (array_keys($validator->errors()->messages()) as $key) {
            $this->query->remove($key);
        }
    }

    public function filters(): array
    {
        return array_filter($this->query->all(), fn ($v) => $v !== null && $v !== '');
    }

    public function filter(string $key, mixed $default = null): mixed
    {
        return $this->filters()[$key] ?? $default;
    }
}
