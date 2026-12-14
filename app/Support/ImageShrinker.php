<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Re-encodes an uploaded photo as a JPEG no bigger than a target size, by
 * lowering the quality and then the dimensions step by step. The service form
 * already shrinks photos in the browser; this is the safety net for anything
 * that still arrives large (old browsers, JavaScript blocked, ...).
 */
class ImageShrinker
{
    /**
     * @return string|null JPEG bytes, or null when the image cannot be read
     *                     (GD missing or an unsupported format).
     */
    public static function toJpeg(UploadedFile $file, int $maxBytes, int $maxSide = 1280): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        // Decoding needs ~5 bytes per pixel; a 48 MP photo would exceed a
        // typical 128 MB limit and kill the request. Raise the limit for this
        // request if allowed, otherwise keep the original file.
        $size = @getimagesize($file->getRealPath());
        if (!$size) {
            return null;
        }
        $needed = (int) ($size[0] * $size[1] * 5 * 1.5) + memory_get_usage();
        if (!self::ensureMemory($needed)) {
            return null;
        }
        $data = @file_get_contents($file->getRealPath());
        $source = $data !== false ? @imagecreatefromstring($data) : false;
        if (!$source) {
            return null;
        }
        $source = self::applyExifOrientation($source, $file->getRealPath());

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($maxSide, max($width, $height));
        $best = null;

        while (true) {
            $scale = min(1, $side / max($width, $height));
            $w = max(1, (int) round($width * $scale));
            $h = max(1, (int) round($height * $scale));

            $canvas = imagecreatetruecolor($w, $h);
            // White behind transparent PNGs instead of black.
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

            foreach ([80, 70, 60, 50, 40] as $quality) {
                ob_start();
                imagejpeg($canvas, null, $quality);
                $jpeg = ob_get_clean();
                if ($best === null || strlen($jpeg) < strlen($best)) {
                    $best = $jpeg;
                }
                if (strlen($jpeg) <= $maxBytes) {
                    imagedestroy($canvas);
                    imagedestroy($source);
                    return $jpeg;
                }
            }
            imagedestroy($canvas);

            if ($side <= 320) {
                break; // smallest we go; return the best we managed
            }
            $side = (int) round($side * 0.75);
        }

        imagedestroy($source);
        return $best;
    }

    private static function ensureMemory(int $bytes): bool
    {
        $limit = self::toBytes((string) ini_get('memory_limit'));
        if ($limit <= 0 || $bytes <= $limit) {
            return true; // unlimited, or enough already
        }
        $wanted = (int) ceil($bytes / 1048576) . 'M';
        return @ini_set('memory_limit', $wanted) !== false
            && self::toBytes((string) ini_get('memory_limit')) >= $bytes;
    }

    private static function toBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (int) $value;
        switch (strtolower(substr($value, -1))) {
            case 'g': return $number * 1073741824;
            case 'm': return $number * 1048576;
            case 'k': return $number * 1024;
            default:  return $number;
        }
    }

    /** Phone photos are often stored sideways with an EXIF "rotate" flag. */
    private static function applyExifOrientation($image, string $path)
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);
                return $rotated;
            }
        }
        return $image;
    }
}
