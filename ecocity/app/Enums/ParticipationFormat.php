<?php

namespace App\Enums;

enum ParticipationFormat: string
{
    case Individual = 'individual';
    case Team = 'team';

    public function label(): string
    {
        return $this === self::Team ? 'Участие в составе команды' : 'Индивидуальное участие';
    }
}
