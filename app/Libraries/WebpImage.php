<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

class WebpImage
{
    public static function upload(UploadedFile $file, int $maxBytes, int $maxDimension, ?int $outputDimension = null, bool $removeLightBackground = false): string
    {
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > $maxBytes) {
            throw new DomainException('The image file is too large. Maximum size is ' . ($maxBytes / 1024) . ' KB.');
        }
        if (! $file->isValid()) {
            throw new DomainException('The image did not upload completely. Choose it again and retry.');
        }
        $info = @getimagesize($file->getTempName());
        if ($info === false || ! in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw new DomainException('Choose a PNG, JPEG or WebP image.');
        }
        if ($info[0] > $maxDimension || $info[1] > $maxDimension) {
            throw new DomainException("Image dimensions must be within {$maxDimension} × {$maxDimension} pixels.");
        }
        $source = file_get_contents($file->getTempName());
        $image = $source === false ? false : @imagecreatefromstring($source);
        if ($image === false) {
            throw new DomainException('This image could not be read.');
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        if ($removeLightBackground) {
            self::removeLightBackground($image, $info[0], $info[1]);
        }
        if ($outputDimension !== null && max($info[0], $info[1]) > $outputDimension) {
            $scale = $outputDimension / max($info[0], $info[1]);
            $resized = imagescale($image, max(1, (int) round($info[0] * $scale)), max(1, (int) round($info[1] * $scale)));
            if ($resized === false) {
                throw new DomainException('The image could not be resized.');
            }
            $image = $resized;
            imagesavealpha($image, true);
        }
        ob_start();
        try {
            $encoded = imagewebp($image, null, 86);
        } finally {
            $webp = ob_get_clean();
        }
        if (! $encoded || ! is_string($webp) || substr($webp, 8, 4) !== 'WEBP') {
            throw new DomainException('The image could not be converted to WebP.');
        }
        return $webp;
    }

    private static function removeLightBackground(\GdImage $image, int $width, int $height): void
    {
        $colors = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($image, $x, $y);
                $red = ($rgba >> 16) & 0xff;
                $green = ($rgba >> 8) & 0xff;
                $blue = $rgba & 0xff;
                $existingAlpha = ($rgba >> 24) & 0x7f;
                $brightness = (int) (($red + $green + $blue) / 3);
                if (max($red, $green, $blue) - min($red, $green, $blue) > 22 || $brightness < 232) {
                    continue;
                }
                $removedAlpha = (int) round(($brightness - 231) * 127 / 24);
                $alpha = min(127, max($existingAlpha, $removedAlpha));
                $colors[$alpha] ??= imagecolorallocatealpha($image, $red, $green, $blue, $alpha);
                imagesetpixel($image, $x, $y, $colors[$alpha]);
            }
        }
    }
}
