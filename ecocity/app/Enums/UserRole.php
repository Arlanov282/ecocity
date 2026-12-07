<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    public function label(): string
    {
        return $this === self::Admin ? 'Администратор' : 'Пользователь';
    }
}
