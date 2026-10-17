<?php

namespace App\Services;

use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Center-weighted-upward 3:4 portrait crops for landing-page photos.
 *
 * Upload slots that hold people (leader:*, head:*, member:*) are served
 * inside fixed 3:4 frames, so uploads are re-framed at store time instead
 * of relying on CSS to hide the mismatch. Two derivatives are generated:
 * 600x800 (served) plus 300x400 (srcset), WebP when GD supports it and
 * optimized JPEG otherwise. Re-encoding drops EXIF/location metadata.
 * The original file is kept untouched alongside the derivatives.
 *
 * GD-gated: supported() is false on hosts without ext-gd (or without JPEG
 * support), in which case callers must store the upload as-is. No new
 * dependencies; pure ext-gd when present.
 */
class PortraitCrop
{
    public const WIDTH = 600;

    public const HEIGHT = 800;

    public const SMALL_WIDTH = 300;

    public const SMALL_HEIGHT = 400;

    public const QUALITY = 80;

    public static function supported(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring')
            && function_exists('imagejpeg') && (imagetypes() & IMG_JPG) !== 0;
    }

    public static function webpSupported(): bool
    {
        return static::supported() && function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0;
    }

    public static function isPortraitSlot(string $slot): bool
    {
        return str_starts_with($slot, 'leader:')
            || str_starts_with($slot, 'head:')
            || str_starts_with($slot, 'member:');
    }

    /**
     * Build the 600x800 + 300x400 derivatives.
     *
     * @return array{path: string, small: string}|null URLs of the derivatives, or null when unavailable.
     */
    public static function process(UploadedFile $file, string $slot): ?array
    {
        if (! static::supported()) {
            return null;
        }

        $raw = @file_get_contents($file->getRealPath());
        $src = $raw === false ? false : @imagecreatefromstring($raw);
        if ($src === false) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 10 || $h < 10) {
            imagedestroy($src);

            return null;
        }

        // 3:4 crop window. Wider sources lose the sides (centered); taller
        // sources lose the bottom first (faces sit high): y sits 25% down
        // the spare height instead of centered.
        $target = 3 / 4;
        if ($w / $h > $target) {
            $cw = (int) round($h * $target);
            $ch = $h;
            $cx = (int) round(($w - $cw) / 2);
            $cy = 0;
        } else {
            $cw = $w;
            $ch = (int) round($w / $target);
            $cx = 0;
            $cy = (int) round(max(0, ($h - $ch) * 0.25));
        }

        $cropped = @imagecrop($src, ['x' => $cx, 'y' => $cy, 'width' => $cw, 'height' => $ch]);
        imagedestroy($src);
        if ($cropped === false) {
            return null;
        }

        $webp = static::webpSupported();
        $ext = $webp ? 'webp' : 'jpg';
        $base = 'portrait-'.sha1($slot.'|'.microtime(true).'|'.random_bytes(8));

        $paths = [];
        foreach ([[self::WIDTH, self::HEIGHT, ''], [self::SMALL_WIDTH, self::SMALL_HEIGHT, '-300x400']] as [$tw, $th, $suffix]) {
            $dst = imagecreatetruecolor($tw, $th);
            imagecopyresampled($dst, $cropped, 0, 0, 0, 0, $tw, $th, $cw, $ch);
            $name = $suffix === ''
                ? "{$base}-portrait-600x800.{$ext}"
                : str_replace('-portrait-600x800.', '-portrait-300x400.', "{$base}-portrait-600x800.{$ext}");
            $tmp = tempnam(sys_get_temp_dir(), 'portrait');
            $ok = $webp
                ? @imagewebp($dst, $tmp, self::QUALITY)
                : @imagejpeg($dst, $tmp, self::QUALITY);
            imagedestroy($dst);
            if (! $ok) {
                @unlink($tmp);
                foreach ($paths as $saved) {
                    Storage::disk('public')->delete($saved);
                }
                imagedestroy($cropped);

                return null;
            }
            $stored = Storage::disk('public')->putFileAs(
                UimContent::IMAGE_DIR, new File($tmp), $name
            );
            @unlink($tmp);
            $paths[] = $stored;
        }
        imagedestroy($cropped);

        // Landing srcset is derived from the served path by swapping the
        // -portrait-600x800 suffix, so names must keep that convention.
        return [
            'path' => Storage::disk('public')->url($paths[0]),
            'small' => Storage::disk('public')->url($paths[1]),
        ];
    }
}
