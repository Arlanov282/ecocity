<?php

namespace App\Support;

class Text
{
    /** Обрезка по границе слова с «…» (для meta description и карточек). */
    public static function excerpt(?string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $limit / 2) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, ' ,.;:-').'…';
    }

    /** Схлопывание пробелов: «  Зелёный   патруль » → «Зелёный патруль». */
    public static function squish(?string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    public static function key(?string $value): string
    {
        return mb_strtolower(self::squish($value));
    }
}
