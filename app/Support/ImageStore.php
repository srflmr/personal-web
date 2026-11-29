<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Saves uploaded images as new WebP files (OWASP "image rewriting").
 *
 * Only the pixels are copied into a new image, so photo metadata (EXIF, including GPS
 * location) and anything hidden in the original file are not kept. The file name is
 * random and never comes from the upload.
 */
class ImageStore
{
    private const MAX_SIDE = 2400;

    private const QUALITY = 85;

    /**
     * Store the image in the folder on the public disk and return its path.
     */
    public static function store(UploadedFile $file, string $folder): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw new RuntimeException('The uploaded image could not be read.');
        }

        $source = self::applyOrientation($source, $file);

        // Scale down so the longest side is at most MAX_SIDE; never scale up.
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        // A new true-colour canvas, so palette PNGs can be saved as WebP and transparency is kept.
        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $contents = ob_get_clean();

        if (! $encoded || $contents === '' || $contents === false) {
            throw new RuntimeException('The image could not be saved as WebP.');
        }

        $path = $folder.'/'.Str::random(40).'.webp';

        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException('The image could not be written to storage.');
        }

        return $path;
    }

    /**
     * Phone photos are often stored sideways with an EXIF "orientation" tag. The tag is not
     * copied, so the pixels are turned upright here. Needs the exif extension; without it,
     * the image is kept as stored.
     */
    private static function applyOrientation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $orientation = (@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated ?: $image;
    }
}
