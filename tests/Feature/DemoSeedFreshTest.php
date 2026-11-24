<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarImage;
use App\Support\DemoPhotos;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** `migrate:fresh --seed` from scratch (no wrapping transaction, so SQLite can VACUUM). */
class DemoSeedFreshTest extends TestCase
{
    use DatabaseMigrations;

    public function test_migrate_fresh_seed_produces_25_cars_with_3_to_4_photos_each(): void
    {
        Storage::fake('public');
        DemoPhotos::flush();

        $this->artisan('migrate:fresh', ['--seed' => true])->assertSuccessful();

        $this->assertSame(25, Car::count());
        $this->assertSame(25, Car::has('images', '>=', 3)->has('images', '<=', 4)->count());
        $this->assertSame(0, CarImage::where('path', 'like', '%.svg')->count());
        $this->assertSame(0, CarImage::whereNull('credit_name')->count());
        $this->assertSame([], Storage::disk('public')->allFiles('cars'));
        $this->assertCount(25, Storage::disk('public')->directories('photos/cars'));
    }
}
