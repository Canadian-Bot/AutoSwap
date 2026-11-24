<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

/** Real image files for upload tests (GD is available), including a JPEG with GPS EXIF. */
trait TestImages
{
    /** A real JPEG/PNG upload of the given size (big enough for the 600px minimum by default). */
    protected function photo(string $name = 'car.jpg', int $width = 1200, int $height = 800): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    /**
     * Writes a JPEG to $path with an APP1 EXIF segment holding an Orientation tag and a GPS IFD
     * (latitude 6.4281 N, longitude 3.4219 E: Lagos), as a phone camera would.
     */
    protected function makeJpegWithGps(string $path, int $width = 900, int $height = 700, int $orientation = 1): string
    {
        $img = imagecreatetruecolor($width, $height);
        imagefill($img, 0, 0, imagecolorallocate($img, 20, 120, 80));
        // A red block in the top-left corner, to check rotation.
        imagefilledrectangle($img, 0, 0, (int) ($width / 4), (int) ($height / 4), imagecolorallocate($img, 220, 20, 20));
        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = (string) ob_get_clean();
        imagedestroy($img);

        $tiff = $this->exifTiff($orientation);
        $app1 = "\xFF\xE1".pack('n', 2 + 6 + strlen($tiff))."Exif\0\0".$tiff;

        // Insert right after the SOI marker.
        file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

        return $path;
    }

    /** Little-endian TIFF block: IFD0 (Orientation, GPS pointer) + GPS IFD (version, lat/lon and refs). */
    private function exifTiff(int $orientation): string
    {
        $entry = fn (int $tag, int $type, int $count, string $value) => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");
        $rational = fn (array $parts) => implode('', array_map(fn ($p) => pack('VV', $p[0], $p[1]), $parts));

        $ifd0At = 8;
        $gpsAt = $ifd0At + 2 + 2 * 12 + 4;   // 38
        $latAt = $gpsAt + 2 + 5 * 12 + 4;    // 104
        $lonAt = $latAt + 24;                // 128

        $ifd0 = pack('v', 2)
            .$entry(0x0112, 3, 1, pack('v', $orientation))   // Orientation (SHORT)
            .$entry(0x8825, 4, 1, pack('V', $gpsAt))        // GPSInfo IFD pointer (LONG)
            .pack('V', 0);

        $gps = pack('v', 5)
            .$entry(0x0000, 1, 4, "\x02\x02\x00\x00")       // GPSVersionID
            .$entry(0x0001, 2, 2, "N\0")                    // GPSLatitudeRef
            .$entry(0x0002, 5, 3, pack('V', $latAt))        // GPSLatitude
            .$entry(0x0003, 2, 2, "E\0")                    // GPSLongitudeRef
            .$entry(0x0004, 5, 3, pack('V', $lonAt))        // GPSLongitude
            .pack('V', 0);

        return "II*\0".pack('V', $ifd0At).$ifd0.$gps
            .$rational([[6, 1], [25, 1], [4116, 100]])
            .$rational([[3, 1], [25, 1], [1884, 100]]);
    }
}
