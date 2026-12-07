<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EventStatus::class)],
            'comment' => ['nullable', 'required_if:status,cancelled', 'string', 'max:500',
                $this->input('status') === 'cancelled' ? 'min:10' : 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required_if' => __('messages.cancel_reason_required'),
            'comment.min' => __('messages.cancel_reason_required'),
        ];
    }
}
