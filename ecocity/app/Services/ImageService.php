<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Обработка изображений мероприятий средствами GD: две версии 16:9 (400×225 и 1200×675)
 * с обрезкой по центру, формат WebP, публичный диск. Исходный файл не сохраняется.
 */
class ImageService
{
    public const SIZES = ['preview' => [400, 225], 'full' => [1200, 675]];

    public function storeEventImage(UploadedFile|string $file): string
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $source = $this->load($path);
        $name = Event::newImageName();
        $disk = Storage::disk('public');
        $disk->makeDirectory('events');

        foreach (self::SIZES as $suffix => [$w, $h]) {
            $canvas = $this->cover($source, $w, $h);
            ob_start();
            imagewebp($canvas, null, 82);
            $disk->put("events/{$name}-{$suffix}.webp", (string) ob_get_clean());
            imagedestroy($canvas);
        }
        imagedestroy($source);

        return $name;
    }

    public function deleteEventImage(?string $name): void
    {
        if (! $name) {
            return;
        }
        foreach (array_keys(self::SIZES) as $suffix) {
            Storage::disk('public')->delete("events/{$name}-{$suffix}.webp");
        }
    }

    /** Тип определяется по содержимому файла (сигнатуре), а не по расширению. */
    private function load(string $path): \GdImage
    {
        $info = @getimagesize($path);
        $image = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (! $image) {
            throw new RuntimeException('Не удалось прочитать изображение.');
        }

        return $image;
    }

    private function cover(\GdImage $src, int $w, int $h): \GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        $sx = (int) floor(($sw - $cw) / 2);
        $sy = (int) floor(($sh - $ch) / 2);

        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $w, $h, $cw, $ch);

        return $dst;
    }
}
