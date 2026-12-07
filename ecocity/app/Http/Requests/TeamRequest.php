<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Support\Text;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team ? $this->user()->can('update', $team) : $this->user()->can('create', Team::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => Text::squish($this->input('name'))]);
    }

    public function rules(): array
    {
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'min:3', 'max:50', function (string $attribute, mixed $value, Closure $fail) use ($team) {
                // Без учёта регистра и повторяющихся пробелов, только среди нерасформированных.
                $exists = Team::active()->where('name_key', Text::key($value))
                    ->when($team, fn ($q) => $q->whereKeyNot($team->id))->exists();
                if ($exists) {
                    $fail(__('messages.team_name_taken'));
                }
            }],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
