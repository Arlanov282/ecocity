<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Concerns\ContactRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VolunteerApplicationRequest extends FormRequest
{
    use ContactRules;

    /** Признак того, что email принадлежит существующему пользователю (для ссылки на вход). */
    public const EMAIL_REGISTERED_FLAG = 'email_registered';

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['full_name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('full_name')) ?? '')]);
        $this->normalizeContacts();
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}-]+(?: [\p{L}-]+)+$/u'],
            'email' => $this->emailRules(unique: false),
            'phone' => $this->phoneRules(unique: false),
            'format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:format,team', 'string', 'min:3', 'max:50'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*' => ['distinct', Rule::enum(TimeSlot::class)],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['team_name.required_if' => __('validation.custom.team_name.required_if')];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('email')) {
                return;
            }
            $email = $this->input('email');
            if (User::where('email', $email)->exists()) {
                $validator->errors()->add('email', __('messages.volunteer_email_registered'));
                session()->flash(self::EMAIL_REGISTERED_FLAG, true);

                return;
            }
            $pending = VolunteerApplication::where('email', $email)->where('status', VolunteerApplicationStatus::Pending->value)->exists();
            if ($pending) {
                $validator->errors()->add('email', __('messages.volunteer_application_pending'));
            }
        }];
    }
}
