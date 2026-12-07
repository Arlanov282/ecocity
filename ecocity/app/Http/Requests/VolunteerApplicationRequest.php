<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Http\Requests\Concerns\ContactRules;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VolunteerApplicationRequest extends FormRequest
{
    use ContactRules;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareContacts();
    }

    public function rules(): array
    {
        return [
            'full_name' => $this->personNameRules(twoWords: true),
            'email' => array_merge(['bail'], $this->emailRules(), [
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (VolunteerApplication::where('pending_email', $value)->exists()) {
                        $fail(__('messages.volunteer_pending_exists'));
                    }
                },
            ]),
            'phone' => $this->phoneRules(unique: false),
            'format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:format,team', 'string', 'min:3', 'max:50'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => [Rule::enum(TimeSlot::class)],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'website' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('messages.volunteer_email_user_exists'),
            'full_name.regex' => 'Укажите имя и фамилию: только буквы, пробел и дефис, минимум два слова.',
            'team_name.required_if' => 'Укажите название команды для участия в составе команды.',
            'slots.required' => 'Выберите хотя бы один вариант удобного времени.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
        ];
    }

    public function isHoneypotFilled(): bool
    {
        return filled($this->input('website'));
    }
}
