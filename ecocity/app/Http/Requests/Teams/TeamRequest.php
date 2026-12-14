<?php

namespace App\Http\Requests\Teams;

use App\Models\Team;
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
        $this->merge(['name' => Team::normalizeName($this->input('name'))]);
    }

    public function rules(): array
    {
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'min:3', 'max:50', function (string $attr, mixed $value, Closure $fail) use ($team) {
                // Уникальность без учёта регистра и повторяющихся пробелов среди нерасформированных команд.
                // Дополнительно обеспечивается уникальным индексом по генерируемому столбцу active_name_key.
                $exists = Team::active()
                    ->where('active_name_key', mb_strtolower((string) $value))
                    ->when($team, fn ($q) => $q->where('id', '!=', $team->id))
                    ->exists();
                if ($exists) {
                    $fail(__('messages.team_name_taken'));
                }
            }],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
