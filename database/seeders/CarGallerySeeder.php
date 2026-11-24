<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Support\CarCoverSvg;
use App\Support\DemoPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Adds extra locally generated photos (mirrored, close-up, dusk) to featured and price-drop cars
 * that have no demo photo set (e.g. listings added later), so the detail-page gallery has something to show.
 * Safe to re-run: skips cars that already have them. Demo listings with a photo set (DemoPhotosSeeder)
 * show only their photos, never drawings.
 */
class CarGallerySeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');

        Car::query()
            ->where(fn ($q) => $q->where('featured', true)->orWhereNotNull('previous_price'))
            ->whereDoesntHave('images', fn ($q) => $q->where('path', 'like', DemoPhotos::DIR.'/%'))
            ->withCount('images')
            ->get()
            ->filter(fn (Car $car) => $car->images_count < 2)
            ->reject(fn (Car $car) => DemoPhotosSeeder::hasPhotoSet($car->make, $car->model, $car->year))
            ->each(function (Car $car) use ($disk) {
                foreach ([1, 2, 3] as $view) {
                    $path = "cars/{$car->id}/view-{$view}.svg";
                    $disk->put($path, CarCoverSvg::make($car->title, "{$car->city}, {$car->state}", $car->make.$car->model, $view));
                    $car->images()->create(['path' => $path, 'position' => $view]);
                }
            });
    }
}
