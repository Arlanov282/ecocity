<?php

namespace App\Support;

/**
 * Нормализация и форматирование казахстанских номеров телефона.
 * Принимаются форматы +7 (701) 123-45-67, 87011234567, 7 701 123 45 67, +77011234567.
 */
class Phone
{
    /** Возвращает номер в виде +77011234567 или null, если номер некорректен. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) !== 10) {
            return null;
        }

        return '+7'.$digits;
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $normalized): string
    {
        if ($normalized === null || ! preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $m)) {
            return (string) $normalized;
        }

        return sprintf('+7 (%s) %s-%s-%s', $m[1], $m[2], $m[3], $m[4]);
    }

    /**
     * Цифры для поиска по подстроке номера, введённого в любом формате.
     * Ведущая 8 в 11-значном номере заменяется на 7.
     */
    public static function searchDigits(string $query): ?string
    {
        $digits = preg_replace('/\D+/', '', $query) ?? '';
        if (strlen($digits) < 3) {
            return null;
        }
        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        return $digits;
    }
}
