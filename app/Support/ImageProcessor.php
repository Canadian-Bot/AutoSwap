<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Turns an uploaded listing photo into a web-sized JPEG plus a card thumbnail, with plain GD.
 *
 * - Auto-orients from the EXIF Orientation tag (phone photos are often stored sideways).
 * - Resizes to at most MAX_SIDE px on the long side and re-encodes as JPEG (quality QUALITY).
 *   GD writes no metadata when it encodes, so EXIF (including GPS location) is stripped.
 * - Makes a THUMB_W x THUMB_H cover-cropped thumbnail.
 * - Rejects photos smaller than MIN_SHORT_SIDE px on the short side.
 *
 * Without GD, the original file is stored unchanged with no thumbnail (CarImage::thumb_url falls back
 * to the full image) and a warning is logged.
 */
class ImageProcessor
{
    public const MAX_SIDE = 1600;
    public const QUALITY = 80;
    public const THUMB_W = 400;
    public const THUMB_H = 267;
    public const MIN_SHORT_SIDE = 600;
    /** Decompression-bomb guard: 25 megapixels (checked from the header, before decoding). */
    public const MAX_PIXELS = 25_000_000;

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromjpeg');
    }

    /**
     * Checks the file is a readable JPG/PNG/WebP of a usable size, reading only its header.
     * Returns the display size (after EXIF rotation).
     *
     * @return array{0:int, 1:int}
     *
     * @throws InvalidImageException
     */
    public function inspect(string $sourcePath): array
    {
        $info = is_file($sourcePath) ? @getimagesize($sourcePath) : false;

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw InvalidImageException::unreadable();
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1) {
            throw InvalidImageException::unreadable();
        }
        if ($width * $height > self::MAX_PIXELS) {
            throw InvalidImageException::tooLarge();
        }
        if (min($width, $height) < self::MIN_SHORT_SIDE) {
            throw InvalidImageException::tooSmall(self::MIN_SHORT_SIDE);
        }

        if ($info[2] === IMAGETYPE_JPEG && in_array($this->orientation($sourcePath), [5, 6, 7, 8], true)) {
            [$width, $height] = [$height, $width];
        }

        return [$width, $height];
    }

    /**
     * Processes $sourcePath and writes the photo to $path and the thumbnail to $thumbPath on $disk.
     *
     * @return array{path:string, thumb_path:?string}
     *
     * @throws InvalidImageException
     */
    public function process(string $sourcePath, string $path, string $thumbPath, string $disk = 'public'): array
    {
        $this->inspect($sourcePath);

        if (! self::available()) {
            Log::warning('ImageProcessor: GD is not available; storing the original photo without a thumbnail or EXIF stripping.', ['path' => $path]);
            Storage::disk($disk)->put($path, file_get_contents($sourcePath));

            return ['path' => $path, 'thumb_path' => null];
        }

        $this->ensureMemoryFor($sourcePath);

        // Decode, orient and shrink, freeing each bigger copy as soon as the next one exists.
        $full = $this->resize($this->orient($this->load($sourcePath), $sourcePath), self::MAX_SIDE);

        try {
            Storage::disk($disk)->put($path, $this->encode($full));

            // The thumbnail comes from the already-resized photo (cheaper than from the original).
            $thumb = $this->cover($full, self::THUMB_W, self::THUMB_H);
            try {
                Storage::disk($disk)->put($thumbPath, $this->encode($thumb));
            } finally {
                imagedestroy($thumb);
            }
        } finally {
            imagedestroy($full);
        }

        return ['path' => $path, 'thumb_path' => $thumbPath];
    }

    /**
     * Decoding needs about w*h*5 bytes (GD truecolor plus overhead), twice over while the canvas is copied.
     * Refuse up front rather than hitting a fatal "Allowed memory size exhausted" error.
     *
     * @throws InvalidImageException
     */
    private function ensureMemoryFor(string $sourcePath): void
    {
        [$w, $h] = @getimagesize($sourcePath) ?: [0, 0];
        $limit = self::memoryLimitBytes();

        if ($limit !== null && memory_get_usage() + $w * $h * 5 * 2 >= $limit) {
            throw InvalidImageException::tooLarge();
        }
    }

    /** memory_limit in bytes, or null when unlimited (-1). */
    public static function memoryLimitBytes(?string $value = null): ?int
    {
        $value = trim((string) ($value ?? ini_get('memory_limit')));

        if ($value === '' || $value === '-1') {
            return null;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function load(string $sourcePath): GdImage
    {
        $type = @getimagesize($sourcePath)[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw InvalidImageException::unreadable();
        }

        // Flatten any transparency (PNG/WebP) onto white, since the output is JPEG.
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagedestroy($image);

        return $canvas;
    }

    private function orientation(string $sourcePath): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($sourcePath);

        return (int) (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1);
    }

    private function orient(GdImage $image, string $sourcePath): GdImage
    {
        if ((@getimagesize($sourcePath)[2] ?? null) !== IMAGETYPE_JPEG) {
            return $image;
        }

        $rotate = function (GdImage $img, int $angle): GdImage {
            $rotated = imagerotate($img, $angle, 0);
            imagedestroy($img);

            return $rotated;
        };

        switch ($this->orientation($sourcePath)) {
            case 2: imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3: $image = $rotate($image, 180);
                break;
            case 4: imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5: imageflip($image, IMG_FLIP_VERTICAL);
                $image = $rotate($image, -90);
                break;
            case 6: $image = $rotate($image, -90);
                break;
            case 7: imageflip($image, IMG_FLIP_HORIZONTAL);
                $image = $rotate($image, -90);
                break;
            case 8: $image = $rotate($image, 90);
                break;
        }

        return $image;
    }

    /** Scales down so the long side is at most $max (never scales up). Frees $image when it returns a new copy. */
    private function resize(GdImage $image, int $max): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = $max / max($w, $h);

        if ($scale >= 1) {
            return $image;
        }

        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($image);

        return $out;
    }

    /** Centre-cropped resize to exactly $tw x $th. */
    private function cover(GdImage $image, int $tw, int $th): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = max($tw / $w, $th / $h);
        $cw = min($w, (int) round($tw / $scale));
        $ch = min($h, (int) round($th / $scale));
        $sx = (int) floor(($w - $cw) / 2);
        $sy = (int) floor(($h - $ch) / 2);

        $out = imagecreatetruecolor($tw, $th);
        imagecopyresampled($out, $image, 0, 0, $sx, $sy, $tw, $th, $cw, $ch);

        return $out;
    }

    private function encode(GdImage $image): string
    {
        imageinterlace($image, true); // progressive JPEG

        ob_start();
        imagejpeg($image, null, self::QUALITY);

        return (string) ob_get_clean();
    }
}
