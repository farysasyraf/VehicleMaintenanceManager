<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores a vehicle photo on the public disk, shrunk to a sensible size so
 * 5–10 MB phone photos don't slow the pages down. Falls back to storing the
 * original file if the image can't be processed.
 */
class VehiclePhoto
{
    public const MAX_EDGE = 1600;

    public const RULES = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];

    public const MESSAGES = [
        'photo.required' => 'Please choose a photo.',
        'photo.image' => 'That file isn\'t a photo. Please choose a JPG, PNG or WEBP image.',
        'photo.mimes' => 'Please choose a JPG, PNG or WEBP photo.',
        'photo.max' => 'That photo is too large. Please choose one under 10 MB.',
        'photo.uploaded' => 'The photo couldn\'t be uploaded. Please try a smaller one.',
    ];

    /**
     * @param  string  $dir  folder on the public disk
     * @param  bool  $square  crop to a centred square (profile pictures)
     */
    public static function store(UploadedFile $file, string $dir = 'vehicles', int $maxEdge = self::MAX_EDGE, bool $square = false): string
    {
        $resized = self::resize($file, $maxEdge, $square);
        if ($resized === null) {
            return $file->store($dir, 'public');
        }

        $path = $dir.'/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, $resized);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** @return string|null JPEG bytes, or null if GD can't handle it */
    private static function resize(UploadedFile $file, int $maxEdge, bool $square): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            return null;
        }

        $src = self::fixOrientation($src, $file);

        $w = imagesx($src);
        $h = imagesy($src);
        $sx = $sy = 0;
        if ($square) {
            $side = min($w, $h);
            $sx = intdiv($w - $side, 2);
            $sy = intdiv($h - $side, 2);
            $w = $h = $side;
        }
        $scale = min(1, $maxEdge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // flatten transparency onto white
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $bytes = ob_get_clean();

        return $bytes ?: null;
    }

    /** Phone cameras store rotation in EXIF; apply it so photos aren't sideways. */
    private static function fixOrientation(\GdImage $img, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'])) {
            return $img;
        }

        $exif = @exif_read_data($file->getRealPath());
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
