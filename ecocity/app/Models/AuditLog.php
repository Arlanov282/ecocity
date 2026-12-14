<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Запись журнала аудита. Записи нельзя изменить или удалить средствами приложения.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'object_type', 'object_id', 'old_values', 'new_values', 'ip_address'];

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
        static::updating(fn () => throw new LogicException('Записи журнала аудита неизменяемы.'));
        static::deleting(fn () => throw new LogicException('Записи журнала аудита нельзя удалить.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actorName(): string
    {
        return $this->user?->name ?? 'Система';
    }

    public const ACTIONS = [
        'auth.login' => 'Вход в систему',
        'auth.login_failed' => 'Неудачная попытка входа',
        'auth.logout' => 'Выход из системы',
        'auth.register' => 'Регистрация',
        'auth.password_changed' => 'Смена пароля',
        'profile.updated' => 'Изменение профиля',
        'event.created' => 'Создание мероприятия',
        'event.updated' => 'Изменение мероприятия',
        'event.deleted' => 'Удаление мероприятия',
        'event.status_changed' => 'Смена статуса мероприятия',
        'event.attendance_saved' => 'Отметка присутствия',
        'registration.confirmed' => 'Регистрация подтверждена',
        'registration.waitlisted' => 'Постановка в лист ожидания',
        'registration.cancelled' => 'Отмена регистрации',
        'registration.excluded' => 'Исключение команды администратором',
        'registration.waitlist_confirmed' => 'Подтверждение из листа ожидания',
        'registration.waitlist_expired' => 'Лист ожидания истёк',
        'registration.cancelled_by_event' => 'Отмена регистрации из-за отмены мероприятия',
        'team.created' => 'Создание команды',
        'team.updated' => 'Изменение команды',
        'team.disbanded' => 'Расформирование команды',
        'team.member_joined' => 'Вступление в команду',
        'team.member_left' => 'Выход из команды',
        'team.captain_transferred' => 'Передача капитанства',
        'join_request.created' => 'Заявка на вступление',
        'join_request.approved' => 'Одобрение заявки на вступление',
        'join_request.rejected' => 'Отклонение заявки на вступление',
        'join_request.withdrawn' => 'Отзыв заявки на вступление',
        'invite.created' => 'Создание приглашения',
        'invite.revoked' => 'Отзыв приглашения',
        'volunteer_application.created' => 'Заявка волонтёра',
        'volunteer_application.approved' => 'Одобрение заявки волонтёра',
        'volunteer_application.rejected' => 'Отклонение заявки волонтёра',
        'user.blocked' => 'Блокировка пользователя',
        'user.unblocked' => 'Разблокировка пользователя',
    ];

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
