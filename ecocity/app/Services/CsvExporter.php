<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV для Excel: UTF-8 с BOM, разделитель «;», потоковая выдача. */
class CsvExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array>  $rows
     */
    public function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_bool($v) ? ($v ? 'Да' : 'Нет') : (string) $v, $row), ';', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
