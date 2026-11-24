<?php

namespace Database\Seeders;

use App\Enums\HeroPage;
use App\Models\HeroSlide;
use App\Support\DemoPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo hero slides using the Unsplash demo photos (copied from database/data/photos).
 * Re-running replaces only the slides this seeder created (photos/hero/...), plus the older
 * generated SVG scene slides (hero/seed/...). Slides an admin uploaded are left alone.
 */
class HeroSlideSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');

        // Old generated scenes: deleting the model also removes its file.
        HeroSlide::where('image_path', 'like', 'hero/seed/%')->get()->each->delete();
        $disk->deleteDirectory('hero/seed');

        // Previous photo slides: a query delete skips the model event, so the shared photo files stay.
        HeroSlide::where('image_path', 'like', DemoPhotos::DIR.'/hero/%')->delete();

        DemoPhotos::publish();

        // [page, manifest file, heading, subheading, button label, button url, overlay %]
        $slides = [
            [HeroPage::Home, 'hero/hero-2.jpg', null, null, null, null, 50],
            [HeroPage::Home, 'hero/hero-1.jpg', 'Trade up without selling first', 'Offer your car plus a cash top-up, with no need to sell at a loss first.', 'Check your swap value', '/#swap', 50],
            [HeroPage::Home, 'hero/hero-4.jpg', 'Reserve it with a deposit', 'Pay a small Paystack deposit and the car is held for you while you inspect.', 'Browse cars', '/cars', 45],
            [HeroPage::Cars, 'hero/hero-3.jpg', null, null, null, null, 55],
            [HeroPage::Guides, 'hero/hero-5.jpg', null, null, null, null, 50],
        ];

        foreach ($slides as [$page, $file, $heading, $sub, $label, $url, $overlay]) {
            $entry = DemoPhotos::find($file);

            HeroSlide::create([
                'page' => $page,
                'image_path' => DemoPhotos::path($file),
                'heading' => $heading,
                'subheading' => $sub,
                'button_label' => $label,
                'button_url' => $url,
                'overlay' => $overlay,
                'position' => HeroSlide::forPage($page)->max('position') + 1,
                'is_active' => true,
                'credit_name' => $entry['photographer_name'] ?? null,
                'credit_url' => $entry['photographer_profile'] ?? null,
                'source_url' => $entry['unsplash_page'] ?? null,
            ]);
        }
    }
}
