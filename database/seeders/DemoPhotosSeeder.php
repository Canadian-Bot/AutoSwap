<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Post;
use App\Models\User;
use App\Support\DemoPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Applies the Unsplash demo photos. Idempotent, so it can be run on an existing database:
 *
 *   php artisan db:seed --class=DemoPhotosSeeder
 *
 * 1. Copies database/data/photos to the public disk (photos/...) and deletes photos there that are no
 *    longer shipped (the old single car photos and those of removed listings).
 * 2. Brings the demo listings in line with DatabaseSeeder::rows(): removes the listings without a photo
 *    set, renames or replaces the listings whose photos show a different car, creates missing demo
 *    listings and refreshes colours and descriptions.
 * 3. Gives each demo listing its photo set (3–4 photos of the same car, each with its credit) in order,
 *    replacing any older photo or generated SVG cover and gallery.
 * 4. Sets the guide covers and re-seeds the hero slides.
 *
 * Only cars that belong to the demo sellers are touched; listings are matched by make, model and year.
 */
class DemoPhotosSeeder extends Seeder
{
    /**
     * Listings changed to match their photos, applied in order:
     * [old make, old model, old year, new make, new model, new year].
     * The first five are from the earlier single-photo update, so older databases still upgrade.
     */
    public const RENAMED = [
        ['Lexus', 'ES 350', 2020, 'Lexus', 'IS 350', 2020],
        ['Lexus', 'GX 460', 2018, 'Lexus', 'LX 570', 2018],
        ['Honda', 'Accord', 2022, 'Honda', 'Accord', 2001],
        ['Kia', 'Sorento', 2016, 'Kia', 'Sportage', 2023],
        ['Mercedes-Benz', 'C250 Coupe', 2014, 'Mercedes-Benz', 'C300 AMG Line', 2016],

        // Photo sets: same model, year (or variant) changed to match the generation in the photos.
        ['Toyota', 'Corolla', 2014, 'Toyota', 'Corolla', 2020],
        ['Toyota', 'Yaris', 2012, 'Toyota', 'Yaris', 2016],
        ['Toyota', 'Land Cruiser', 2024, 'Toyota', 'Land Cruiser Prado', 2008],
        ['Lexus', 'RX 350', 2019, 'Lexus', 'RX 350', 2023],
        ['Lexus', 'IS 350', 2020, 'Lexus', 'IS 350', 2016],
        ['Honda', 'Accord', 2018, 'Honda', 'Accord', 2007],
        ['Honda', 'CR-V', 2015, 'Honda', 'CR-V', 2010],
        ['Hyundai', 'Elantra', 2017, 'Hyundai', 'Elantra', 2022],
        ['Hyundai', 'Santa Fe', 2021, 'Hyundai', 'Santa Fe', 2024],
        ['Mercedes-Benz', 'C300', 2017, 'Mercedes-Benz', 'C300', 2019],
        ['Mercedes-Benz', 'GLE 350', 2021, 'Mercedes-Benz', 'AMG GLE 53 Coupe', 2021],
        ['Ford', 'Explorer', 2017, 'Ford', 'Explorer', 2015],
        ['Nissan', 'Pathfinder', 2004, 'Nissan', 'Pathfinder', 2003],

        // Photo sets: no set of the old model exists, so the listing becomes the car in the photos.
        ['Toyota', 'Camry', 2025, 'Toyota', 'Tacoma', 2020],
        ['Toyota', 'Camry', 2012, 'Mercedes-Benz', 'AMG GLE 53 Coupe', 2020],
        ['Toyota', 'Sienna', 2014, 'Kia', 'Carnival', 2022],
        ['Lexus', 'LX 570', 2018, 'Lexus', 'GX 460', 2021],
        ['Mercedes-Benz', 'GLK 350', 2013, 'Mercedes-Benz', 'GLB 250', 2021],
    ];

    /** Demo listings removed because no set of 3+ photos of one car (with an exterior shot) exists: [make, model, year]. */
    public const REMOVED = [
        ['Toyota', 'Corolla', 2016],
        ['Toyota', 'Corolla', 2010],
        ['Toyota', 'Highlander', 2018],
        ['Lexus', 'RX 350', 2013],
        ['Kia', 'Rio', 2018],
        ['Toyota', 'Hiace', 2015],
        ['Honda', 'Pilot', 2017],
    ];

    /** Guide covers: [slug, title keyword, manifest file]. */
    public const GUIDE_COVERS = [
        ['tokunbo-vs-nigerian-used-which-should-you-buy', 'Tokunbo', 'guides/guide-tokunbo.jpg'],
        ['pre-purchase-inspection-checklist-print-this', 'inspection', 'guides/guide-inspection.jpg'],
        ['how-car-swapping-works-on-autoswap', 'swapping works', 'guides/guide-swap.jpg'],
        ['7-ways-to-avoid-car-scams-in-nigeria', 'scams', 'guides/guide-scams.jpg'],
    ];

    /** Whether a demo listing with this make, model and year has a photo set. */
    public static function hasPhotoSet(string $make, string $model, int $year): bool
    {
        return DemoPhotos::carSet($make, $model, $year) !== [];
    }

    public function run(): void
    {
        DemoPhotos::publish();
        DemoPhotos::prune();

        $sellers = $this->demoSellers();

        if ($sellers !== []) {
            $this->removeListings($sellers);
            $this->syncListings($sellers);
            $this->attachCarPhotos($sellers);
        }

        $this->attachGuideCovers();
        $this->call(HeroSlideSeeder::class);
    }

    /** @return array<string, User> Demo sellers that exist, keyed like DatabaseSeeder::people(). */
    private function demoSellers(): array
    {
        $emails = collect(DatabaseSeeder::people())->map(fn ($p) => $p[1]);
        $users = User::whereIn('email', $emails->values())->get()->keyBy('email');

        return $emails->map(fn ($email) => $users->get($email))->filter()->all();
    }

    /**
     * Delete the demo listings without a photo set, with their images and per-car image files.
     * Favourites and recently viewed live in the visitor's session and skip cars that no longer exist.
     *
     * @param  array<string, User>  $sellers
     */
    private function removeListings(array $sellers): void
    {
        $disk = Storage::disk('public');

        foreach (self::REMOVED as [$make, $model, $year]) {
            Car::query()->whereIn('user_id', collect($sellers)->pluck('id'))
                ->where(['make' => $make, 'model' => $model, 'year' => $year])
                ->with('images')->get()
                ->each(function (Car $car) use ($disk) {
                    foreach ($car->images as $image) {
                        // Shared demo photos are removed by DemoPhotos::prune(); per-car files (SVGs, uploads) here.
                        if (! str_starts_with($image->path, DemoPhotos::DIR.'/')) {
                            $disk->delete(array_values(array_filter([$image->path, $image->thumb_path])));
                        }
                        $image->delete();
                    }
                    $disk->deleteDirectory("cars/{$car->id}");
                    $car->delete();
                });
        }
    }

    /** @param array<string, User> $sellers */
    private function syncListings(array $sellers): void
    {
        $sellerIds = collect($sellers)->pluck('id');
        $demoCars = fn () => Car::query()->whereIn('user_id', $sellerIds);

        foreach (self::RENAMED as [$make, $oldModel, $oldYear, $newMake, $newModel, $newYear]) {
            // Never create a duplicate: skip when the new listing already exists.
            if ($demoCars()->where(['make' => $newMake, 'model' => $newModel, 'year' => $newYear])->exists()) {
                continue;
            }

            $demoCars()->where(['make' => $make, 'model' => $oldModel, 'year' => $oldYear])->get()
                ->each(function (Car $car) use ($newMake, $newModel, $newYear) {
                    $car->forceFill(['make' => $newMake, 'model' => $newModel, 'year' => $newYear])->save();
                    $this->retitle($car);
                });
        }

        $renamedTo = collect(self::RENAMED)->map(fn ($r) => "{$r[3]}|{$r[4]}|{$r[5]}")->flip();

        foreach (DatabaseSeeder::rows() as $i => $row) {
            $seller = $sellers[$row[0]] ?? null;

            if (! $seller) {
                continue;
            }

            $attributes = DatabaseSeeder::attributes($row, $i);
            $where = ['make' => $row[1], 'model' => $row[2], 'year' => $row[3]];
            $car = $seller->cars()->where($where)->first() ?? $demoCars()->where($where)->first();

            if (! $car) {
                DatabaseSeeder::createCar($row, $i, $seller);

                continue;
            }

            // Changed listings take every attribute from the row (and its seller, which differs for variety);
            // the others only colour and description, so a reservation or sale made in the app is left alone.
            $changed = $renamedTo->has("{$row[1]}|{$row[2]}|{$row[3]}");

            $car->fill($changed
                ? collect($attributes)->except(['title'])->all()
                : collect($attributes)->only(['color', 'description'])->all()
            );

            if ($changed) {
                $car->forceFill(['user_id' => $seller->id]);
            }

            $car->save();
            $this->retitle($car);
        }
    }

    private function retitle(Car $car): void
    {
        $title = "{$car->year} {$car->make} {$car->model}";

        if ($car->title !== $title) {
            $car->forceFill(['title' => $title, 'slug' => Car::uniqueSlug($title)])->save();
        }
    }

    /**
     * Give each demo listing exactly its photo set, positions 1..n (photo 1 is the cover).
     *
     * @param  array<string, User>  $sellers
     */
    private function attachCarPhotos(array $sellers): void
    {
        $disk = Storage::disk('public');

        Car::query()->whereIn('user_id', collect($sellers)->pluck('id'))->with('images')->get()
            ->each(function (Car $car) use ($disk) {
                $set = DemoPhotos::carSet($car->make, $car->model, $car->year);

                if ($set === []) {
                    return;
                }

                $wanted = collect($set)->values()->map(fn (array $entry, int $n) => [
                    'path' => DemoPhotos::path($entry['file']),
                    'thumb_path' => DemoPhotos::thumbPath($entry['file']),
                    'alt' => $entry['alt'],
                    'position' => $n + 1,
                    'credit_name' => $entry['photographer_name'],
                    'credit_url' => $entry['photographer_profile'],
                    'source_url' => $entry['unsplash_page'],
                ]);

                $current = $car->images->sortBy(['position', 'id'])->values();

                if ($current->pluck('path')->all() === $wanted->pluck('path')->all()) {
                    $current->each(fn ($image, $n) => $image->update($wanted[$n]));

                    return;
                }

                // Replace whatever was there (an older single photo, or an SVG cover and gallery).
                foreach ($current as $image) {
                    if (! str_starts_with($image->path, DemoPhotos::DIR.'/')) {
                        $disk->delete(array_values(array_filter([$image->path, $image->thumb_path])));
                    }
                    $image->delete();
                }

                if ($disk->allFiles("cars/{$car->id}") === []) {
                    $disk->deleteDirectory("cars/{$car->id}");
                }

                $wanted->each(fn (array $attributes) => $car->images()->create($attributes));
            });
    }

    private function attachGuideCovers(): void
    {
        $manifest = DemoPhotos::manifest();

        foreach (self::GUIDE_COVERS as [$slug, $keyword, $file]) {
            $entry = $manifest[$file] ?? null;
            $post = Post::where('slug', $slug)->first() ?? Post::where('title', 'like', "%{$keyword}%")->first();

            // Leave covers that someone set by hand alone.
            if (! $entry || ! $post || ($post->cover && ! str_starts_with($post->cover, DemoPhotos::DIR.'/'))) {
                continue;
            }

            $post->update([
                'cover' => DemoPhotos::path($file),
                'cover_credit_name' => $entry['photographer_name'],
                'cover_credit_url' => $entry['photographer_profile'],
                'cover_source_url' => $entry['unsplash_page'],
            ]);
        }
    }
}
