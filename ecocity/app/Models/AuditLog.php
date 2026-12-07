<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Журнал аудита: только добавление, изменение и удаление запрещены. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'old_values', 'new_values', 'ip_address'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Записи журнала аудита нельзя изменять.'));
        static::deleting(fn () => throw new LogicException('Записи журнала аудита нельзя удалять.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
