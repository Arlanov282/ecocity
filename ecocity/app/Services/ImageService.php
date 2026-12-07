<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Обработка изображений мероприятий средствами GD: две WebP-версии 16:9. */
class ImageService
{
    public const SIZES = ['thumb' => [400, 225], 'full' => [1200, 675]];

    public function store(UploadedFile $file): string
    {
        // Тип определяется по содержимому файла, а не по расширению.
        $info = @getimagesize($file->getRealPath());
        $source = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };
        if (! $source) {
            throw new BusinessRuleException(__('messages.image_invalid'));
        }

        $name = Str::lower(Str::random(32));
        $srcW = imagesx($source);
        $srcH = imagesy($source);

        // Обрезка по центру до соотношения 16:9.
        $cropW = $srcW;
        $cropH = (int) round($srcW * 9 / 16);
        if ($cropH > $srcH) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * 16 / 9);
        }
        $x = (int) (($srcW - $cropW) / 2);
        $y = (int) (($srcH - $cropH) / 2);

        foreach (self::SIZES as $suffix => [$w, $h]) {
            $canvas = imagecreatetruecolor($w, $h);
            imagecopyresampled($canvas, $source, 0, 0, $x, $y, $w, $h, $cropW, $cropH);
            ob_start();
            imagewebp($canvas, null, 82);
            Storage::disk('public')->put("events/{$name}_{$suffix}.webp", ob_get_clean());
            imagedestroy($canvas);
        }
        imagedestroy($source);

        return $name;
    }

    public function delete(?string $name): void
    {
        if (! $name) {
            return;
        }
        foreach (array_keys(self::SIZES) as $suffix) {
            Storage::disk('public')->delete("events/{$name}_{$suffix}.webp");
        }
    }
}
