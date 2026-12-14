<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use App\Support\LocalTime;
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
        $dt = ['required', 'date_format:'.LocalTime::INPUT_FORMAT];

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => $dt,
            'ends_at' => array_merge($dt, ['after:starts_at']),
            'address' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:'.(int) config('ecocity.min_team_size'), 'max:1000'],
            'registration_starts_at' => $dt,
            'registration_ends_at' => array_merge($dt, ['after_or_equal:registration_starts_at', 'before_or_equal:starts_at']),
            // Тип проверяется по содержимому (mimetypes использует finfo), а не по расширению
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:min_width=800,min_height=450'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [$this->route('event') ? 'required' : 'nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Окончание мероприятия должно быть позже начала.',
            'registration_ends_at.after_or_equal' => 'Окончание регистрации не может быть раньше её начала.',
            'registration_ends_at.before_or_equal' => 'Окончание регистрации не может быть позже начала мероприятия.',
            'image.mimetypes' => 'Изображение должно быть в формате JPEG, PNG или WebP.',
            'image.max' => 'Размер изображения не может превышать 2 МБ.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }
            $start = LocalTime::parse($this->input('starts_at'));
            $end = LocalTime::parse($this->input('ends_at'));
            if ($start && $end && $start->diffInMinutes($end) > 12 * 60) {
                $validator->errors()->add('ends_at', 'Длительность мероприятия не может превышать 12 часов.');
            }
        }];
    }
}
