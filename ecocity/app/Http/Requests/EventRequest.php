<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\DateTimeHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', Event::class);
    }

    public function rules(): array
    {
        $dt = 'date_format:Y-m-d\TH:i';

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', $dt],
            'ends_at' => ['required', $dt, 'after:starts_at'],
            'address' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:'.config('ecocity.min_team_size'), 'max:1000'],
            'registration_starts_at' => ['required', $dt],
            'registration_ends_at' => ['required', $dt, 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            'image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=800,min_height=450'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [$this->route('event') ? 'required' : 'nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $start = DateTimeHelper::fromInput($this->input('starts_at'));
            $end = DateTimeHelper::fromInput($this->input('ends_at'));
            $max = (int) config('ecocity.max_event_hours');
            if ($start && $end && $end->gt($start) && $start->diffInMinutes($end) > $max * 60) {
                $validator->errors()->add('ends_at', "Длительность мероприятия — не более {$max} часов.");
            }
        }];
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Окончание должно быть позже начала.',
            'registration_ends_at.before_or_equal' => 'Окончание регистрации — не позже начала мероприятия.',
            'registration_ends_at.after_or_equal' => 'Окончание регистрации — не раньше её начала.',
            'image.dimensions' => 'Минимальный размер изображения — 800×450 px.',
        ];
    }

    /** Данные для модели: даты переведены из Asia/Almaty в UTC. */
    public function eventData(): array
    {
        $data = $this->safe()->only(['title', 'direction_id', 'description', 'address', 'capacity']);
        foreach (['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'] as $field) {
            $data[$field] = DateTimeHelper::fromInput($this->validated($field));
        }

        return $data;
    }
}
