<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV для Microsoft Excel: UTF-8 с BOM, разделитель «;», потоковая выдача. */
class Csv
{
    /** @param iterable<array> $rows */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => self::safe((string) $v), $row), ';', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Защита от CSV-инъекций формул в Excel. */
    private static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+7 \(/', $value) ? "'".$value : $value;
    }
}
