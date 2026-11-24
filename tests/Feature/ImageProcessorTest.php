<?php

namespace Tests\Feature;

use App\Support\ImageProcessor;
use App\Support\InvalidImageException;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestImages;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    use TestImages;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->dir = sys_get_temp_dir().'/autoswap-img-'.uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_gd_and_exif_are_available(): void
    {
        $this->assertTrue(extension_loaded('gd'), 'GD extension missing');
        $this->assertTrue(function_exists('exif_read_data'), 'EXIF extension missing');
        $this->assertTrue(ImageProcessor::available());
    }

    public function test_strips_exif_gps_and_makes_a_thumbnail(): void
    {
        $source = $this->makeJpegWithGps($this->dir.'/gps.jpg');

        // The fixture really has GPS data.
        $before = exif_read_data($source, null, true);
        $this->assertArrayHasKey('GPS', $before);
        $this->assertArrayHasKey('GPSLatitude', $before['GPS']);

        $result = (new ImageProcessor)->process($source, 'listings/1/a.jpg', 'listings/1/thumbs/a.jpg');

        $disk = Storage::disk('public');
        $disk->assertExists(['listings/1/a.jpg', 'listings/1/thumbs/a.jpg']);
        $this->assertSame('listings/1/thumbs/a.jpg', $result['thumb_path']);

        $out = $disk->path('listings/1/a.jpg');
        $exif = @exif_read_data($out, null, true) ?: [];
        $this->assertArrayNotHasKey('GPS', $exif);
        foreach ($exif as $section) {
            foreach (array_keys((array) $section) as $key) {
                $this->assertStringStartsNotWith('GPS', (string) $key, 'GPS tag survived processing');
            }
        }
        $this->assertStringNotContainsString('Exif', substr(file_get_contents($out), 0, 64));

        [$w, $h] = getimagesize($out);
        $this->assertSame([900, 700], [$w, $h], 'small enough photos are not scaled up');
        $this->assertSame([400, 267], array_slice(getimagesize($disk->path('listings/1/thumbs/a.jpg')), 0, 2));
    }

    public function test_resizes_large_photos_and_reencodes_png_as_jpeg(): void
    {
        $png = $this->dir.'/big.png';
        $img = imagecreatetruecolor(3000, 2000);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagepng($img, $png);
        imagedestroy($img);

        (new ImageProcessor)->process($png, 'listings/2/b.jpg', 'listings/2/thumbs/b.jpg');

        $info = getimagesize(Storage::disk('public')->path('listings/2/b.jpg'));
        $this->assertSame([1600, 1067], [$info[0], $info[1]]);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
    }

    public function test_applies_exif_orientation(): void
    {
        $source = $this->makeJpegWithGps($this->dir.'/rotated.jpg', 900, 700, 6);

        $this->assertSame([700, 900], (new ImageProcessor)->inspect($source));

        (new ImageProcessor)->process($source, 'listings/3/c.jpg', 'listings/3/thumbs/c.jpg');

        $out = Storage::disk('public')->path('listings/3/c.jpg');
        $this->assertSame([700, 900], array_slice(getimagesize($out), 0, 2));

        // Orientation 6 = rotate 90° clockwise: the red top-left corner ends up top-right.
        $img = imagecreatefromjpeg($out);
        $red = fn (int $x, int $y) => (imagecolorat($img, $x, $y) >> 16) & 0xFF;
        $this->assertGreaterThan(180, $red(680, 20));
        $this->assertLessThan(80, $red(20, 20));
    }

    public function test_rejects_small_and_unreadable_images(): void
    {
        $small = $this->dir.'/small.jpg';
        imagejpeg(imagecreatetruecolor(800, 500), $small);

        try {
            (new ImageProcessor)->process($small, 'listings/4/d.jpg', 'listings/4/thumbs/d.jpg');
            $this->fail('A 500px-high photo should be rejected');
        } catch (InvalidImageException $e) {
            $this->assertStringContainsString('too small', $e->getMessage());
        }

        $fake = $this->dir.'/fake.jpg';
        file_put_contents($fake, '<?php echo "not an image";');

        $this->expectException(InvalidImageException::class);
        (new ImageProcessor)->process($fake, 'listings/4/e.jpg', 'listings/4/thumbs/e.jpg');
    }

    public function test_images_over_25_megapixels_are_rejected_before_decoding(): void
    {
        // A JPEG header (SOI + SOF0) claiming 6000 x 5000 = 30 MP: getimagesize() reads it, there is no pixel data.
        $path = $this->dir.'/huge-header.jpg';
        file_put_contents($path, "\xFF\xD8\xFF\xC0".pack('n', 17)."\x08".pack('n', 5000).pack('n', 6000)
            ."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01"."\xFF\xD9");
        $this->assertSame([6000, 5000], array_slice(getimagesize($path), 0, 2));

        try {
            (new ImageProcessor)->process($path, 'listings/5/f.jpg', 'listings/5/thumbs/f.jpg');
            $this->fail('A 30 MP image should be rejected');
        } catch (InvalidImageException $e) {
            $this->assertSame('Photo too large, please use a smaller one.', $e->getMessage());
        }
        Storage::disk('public')->assertMissing('listings/5/f.jpg');
    }

    public function test_memory_limit_parsing(): void
    {
        $this->assertNull(ImageProcessor::memoryLimitBytes('-1'));
        $this->assertSame(512 * 1024 * 1024, ImageProcessor::memoryLimitBytes('512M'));
        $this->assertSame(2 * 1024 ** 3, ImageProcessor::memoryLimitBytes('2G'));
        $this->assertSame(128 * 1024, ImageProcessor::memoryLimitBytes('128K'));
    }
}