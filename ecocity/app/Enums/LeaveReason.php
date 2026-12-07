<?php

namespace App\Enums;

enum LeaveReason: string
{
    case Left = 'left';
    case KickedByCaptain = 'kicked_by_captain';
    case KickedByAdmin = 'kicked_by_admin';
    case Blocked = 'blocked';
    case Disbanded = 'disbanded';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Вышел сам',
            self::KickedByCaptain => 'Исключён капитаном',
            self::KickedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::Disbanded => 'Команда расформирована',
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
