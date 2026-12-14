<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /** Поля, которые никогда не попадают в журнал. */
    private const SENSITIVE = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'token_hash', '_token'];

    /**
     * @param  User|false|null  $actor  null — текущий пользователь; false — действие системы
     */
    public function log(string $action, ?Model $object = null, array $old = [], array $new = [], User|false|null $actor = null, ?string $objectType = null, ?int $objectId = null): AuditLog
    {
        $user = $actor === false ? null : ($actor ?? Auth::user());

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'object_type' => $objectType ?? ($object ? class_basename($object) : null),
            'object_id' => $objectId ?? $object?->getKey(),
            'old_values' => $old ? $this->clean($old) : null,
            'new_values' => $new ? $this->clean($new) : null,
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }

    /** Разница между старыми и новыми значениями изменённых полей. */
    public function diff(array $before, array $after): array
    {
        $old = [];
        $new = [];
        foreach ($after as $key => $value) {
            $prev = $before[$key] ?? null;
            if ($this->normalize($prev) !== $this->normalize($value)) {
                $old[$key] = $this->normalize($prev);
                $new[$key] = $this->normalize($value);
            }
        }

        return [$old, $new];
    }

    private function normalize(mixed $v): mixed
    {
        if ($v instanceof \BackedEnum) {
            return $v->value;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i:s');
        }

        return $v;
    }

    private function clean(array $values): array
    {
        $values = Arr::except($values, self::SENSITIVE);

        return array_map(fn ($v) => $this->normalize($v), $values);
    }
}
