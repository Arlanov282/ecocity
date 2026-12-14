<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Операция запрещена бизнес-правилами. Обрабатывается глобально (bootstrap/app.php):
 * пользователь возвращается на предыдущую страницу с сохранёнными данными формы
 * и понятным сообщением о причине.
 */
class BusinessRuleException extends RuntimeException
{
    public static function trans(string $key, array $replace = []): self
    {
        return new self(__('messages.'.$key, $replace));
    }
}
