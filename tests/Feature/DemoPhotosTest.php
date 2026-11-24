<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Enums\HeroPage;
use App\Enums\Transmission;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\HeroSlide;
use App\Models\Post;
use App\Models\User;
use App\Support\CarCoverSvg;
use App\Support\DemoPhotos;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoPhotosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        DemoPhotos::flush();
    }

    private function car(string $make, string $model, int $year): ?Car
    {
        return Car::where(['make' => $make, 'model' => $model, 'year' => $year])->first();
    }

    /** @return array{0:int, 1:array<int, string>, 2:array<int, string>} counter total, thumbnail srcs, thumbnail buttons */
    private function gallery(string $html): array
    {
        preg_match('#data-test="image-count">\s*<span x-text="index \+ 1">1</span> / (\d+)#', $html, $count);
        preg_match_all('#<button[^>]*data-test="gallery-thumb"[^>]*>\s*<img src="([^"]+)"#s', $html, $thumbs);
        preg_match_all('#<button[^>]*data-test="gallery-thumb"[^>]*>#s', $html, $buttons);

        return [(int) ($count[1] ?? 0), $thumbs[1], $buttons[0]];
    }

    public function test_seeding_copies_the_photo_sets_and_thumbnails_to_the_public_disk(): void
    {
        $this->seed();

        $disk = Storage::disk('public');

        foreach ([
            'photos/cars/toyota-camry-2020/1.jpg', 'photos/cars/toyota-camry-2020/thumbs/3.jpg',
            'photos/cars/kia-carnival-2022/4.jpg', 'photos/cars/kia-carnival-2022/thumbs/4.jpg',
            'photos/cars/nissan-pathfinder-2003/1.jpg', 'photos/cars/nissan-pathfinder-2003/thumbs/1.jpg',
            'photos/hero/hero-2.jpg', 'photos/guides/guide-scams.jpg', 'photos/sections/cta.jpg',
        ] as $path) {
            $this->assertTrue($disk->exists($path), "{$path} was not copied");
        }

        // The old single car photos and the photos of removed listings are not shipped.
        $this->assertSame([], $disk->files('photos/cars'));
        foreach (['photos/cars/toyota-camry-1.jpg', 'photos/cars/toyota-hiace-1.jpg', 'photos/cars/kia-rio-1.jpg', 'photos/cars/thumbs/toyota-camry-1.jpg'] as $path) {
            $disk->assertMissing($path);
        }
        $this->assertCount(25, $disk->directories('photos/cars'));
    }

    public function test_every_demo_listing_has_three_or_four_credited_photos_and_no_drawings(): void
    {
        $this->seed();

        $cars = Car::with('images')->get();
        $this->assertCount(25, $cars);

        foreach ($cars as $car) {
            $n = $car->images->count();
            $this->assertTrue($n >= 3 && $n <= 4, "{$car->title} has {$n} images");
            $this->assertSame(range(1, $n), $car->images->pluck('position')->all(), "{$car->title} positions");

            foreach ($car->images as $image) {
                $this->assertStringStartsWith('photos/cars/'.DemoPhotos::setFolder($car->make, $car->model, $car->year).'/', $image->path);
                $this->assertStringEndsWith('.jpg', $image->path);
                $this->assertStringContainsString('/thumbs/', $image->thumb_path);
                $this->assertNotEmpty($image->alt);
                $this->assertNotEmpty($image->credit_name);
                $this->assertStringStartsWith('https://unsplash.com/@', $image->credit_url);
                $this->assertStringStartsWith('https://unsplash.com/photos/', $image->source_url);
            }

            // The cover is photo 1 of the set.
            $this->assertStringEndsWith('/1.jpg', $car->cover()->path);
        }

        $this->assertSame(0, CarImage::where('path', 'like', '%.svg')->count());
        $this->assertSame(0, CarImage::whereNull('credit_name')->count());
    }

    public function test_removed_listings_are_gone_and_replacements_exist(): void
    {
        $this->seed();

        foreach (DemoPhotosSeeder::REMOVED as [$make, $model, $year]) {
            $this->assertNull($this->car($make, $model, $year), "{$year} {$make} {$model} should be gone");
        }

        foreach ([
            ['Toyota', 'Camry', 2025], ['Toyota', 'Camry', 2012], ['Toyota', 'Sienna', 2014], ['Lexus', 'LX 570', 2018],
            ['Mercedes-Benz', 'GLK 350', 2013], ['Mercedes-Benz', 'GLE 350', 2021], ['Toyota', 'Land Cruiser', 2024],
        ] as [$make, $model, $year]) {
            $this->assertNull($this->car($make, $model, $year), "{$year} {$make} {$model} should have been replaced");
        }

        foreach ([
            ['Toyota', 'Tacoma', 2020, 'Black', 'Pickup'],
            ['Mercedes-Benz', 'AMG GLE 53 Coupe', 2020, 'Black', 'SUV'],
            ['Mercedes-Benz', 'AMG GLE 53 Coupe', 2021, 'White', 'SUV'],
            ['Kia', 'Carnival', 2022, 'Grey', 'Minivan'],
            ['Lexus', 'GX 460', 2021, 'Black', 'SUV'],
            ['Mercedes-Benz', 'GLB 250', 2021, 'White', 'SUV'],
            ['Toyota', 'Land Cruiser Prado', 2008, 'Silver', 'SUV'],
            ['Toyota', 'Yaris', 2016, 'White', 'Sedan'],
            ['Toyota', 'Corolla', 2020, 'White', 'Sedan'],
            ['Toyota', 'Camry', 2020, 'Grey', 'Sedan'],
            ['Lexus', 'RX 350', 2023, 'Silver', 'SUV'],
            ['Lexus', 'IS 350', 2016, 'Silver', 'Sedan'],
            ['Honda', 'Accord', 2007, 'Silver', 'Sedan'],
            ['Honda', 'CR-V', 2010, 'White', 'Crossover'],
            ['Hyundai', 'Elantra', 2022, 'Black', 'Sedan'],
            ['Hyundai', 'Santa Fe', 2024, 'Red', 'SUV'],
            ['Kia', 'Sportage', 2023, 'Dark Grey', 'SUV'],
            ['Mercedes-Benz', 'C300', 2019, 'Grey', 'Sedan'],
            ['Ford', 'Explorer', 2015, 'Black', 'SUV'],
            ['Ford', 'Ranger Wildtrak', 2020, 'Blue', 'Pickup'],
            ['Nissan', 'Pathfinder', 2003, 'Silver', 'SUV'],
        ] as [$make, $model, $year, $color, $body]) {
            $car = $this->car($make, $model, $year);
            $this->assertNotNull($car, "{$year} {$make} {$model} is missing");
            $this->assertSame("{$year} {$make} {$model}", $car->title);
            $this->assertStringStartsWith(Str::slug($car->title), $car->slug);
            $this->assertSame($color, $car->color, "{$car->title} colour");
            $this->assertSame($body, $car->body_type, "{$car->title} body");
            $this->assertStringContainsString("in {$color}", $car->description);
        }

        $carnival = $this->car('Kia', 'Carnival', 2022);
        $this->assertStringContainsString('SX trim', $carnival->description);
        $this->assertStringNotContainsString('Sienna', $carnival->description);

        // The two GLE Coupes do not look like the same listing.
        $white = $this->car('Mercedes-Benz', 'AMG GLE 53 Coupe', 2021);
        $black = $this->car('Mercedes-Benz', 'AMG GLE 53 Coupe', 2020);
        $this->assertNotSame($white->user_id, $black->user_id);
        $this->assertNotSame($white->state, $black->state);
        $this->assertNotSame($white->price, $black->price);

        $this->get('/cars?make=Kia')->assertOk()->assertSee('2022 Kia Carnival')->assertSee('2023 Kia Sportage');
        $this->get('/cars?body_type=Bus')->assertOk();
        $this->get('/')->assertOk()->assertSee('data-test="body-types"', false);
    }

    public function test_car_page_gallery_renders_every_photo_thumbnail_and_credit(): void
    {
        $this->seed();

        $car = $this->car('Kia', 'Carnival', 2022)->load('images');
        $html = $this->get(route('cars.show', $car))->assertOk()->getContent();

        [$total, $thumbs, $buttons] = $this->gallery($html);
        $this->assertSame(4, $car->images->count());
        $this->assertSame($car->images->count(), $total, 'counter total');
        $this->assertSame($car->images->map->thumb_url->all(), $thumbs, 'thumbnail strip uses thumb_path, in order');

        foreach ($car->images->values() as $n => $image) {
            $this->assertStringContainsString('data-credit-name="'.e($image->credit_name).'"', $buttons[$n]);
            $this->assertStringContainsString('data-credit-profile="'.$image->credit_url.'"', $buttons[$n]);
            $this->assertStringContainsString('data-credit-source="'.$image->source_url.'"', $buttons[$n]);
            $this->assertStringContainsString('aria-label="Show photo '.($n + 1).' of 4"', $buttons[$n]);
        }

        // Main image: photo 1, loaded eagerly; the credit line and the lightbox credit follow the active photo.
        $first = $car->images->first();
        $this->assertMatchesRegularExpression('#<img src="'.preg_quote($first->url(), '#').'" :src="current.url"[^>]*loading="eager"#', $html);
        $this->assertStringContainsString('x-text="current.credit?.name">'.e($first->credit_name).'</a>', $html);
        $this->assertStringContainsString(':href="current.credit?.profile"', $html);
        $this->assertStringContainsString('data-test="lightbox-credit"', $html);
        $this->assertStringContainsString('data-test="lightbox-count"', $html);

        // The other full-size photos only load when shown.
        foreach ($car->images->skip(1) as $image) {
            $this->assertStringNotContainsString('src="'.$image->url().'"', $html);
        }

        // OG uses the cover; JSON-LD lists every photo.
        $this->assertStringContainsString('<meta property="og:image" content="'.$first->url().'">', $html);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertSame($car->images->map->url()->all(), json_decode($m[1], true)['image']);
    }

    public function test_drawing_only_cars_show_no_credit(): void
    {
        $car = Car::factory()->create();
        Storage::disk('public')->put('cars/x/cover.svg', CarCoverSvg::make('Test', 'Test', 'Test'));
        CarImage::create(['car_id' => $car->id, 'path' => 'cars/x/cover.svg', 'position' => 0]);

        $this->get(route('cars.show', $car))->assertOk()
            ->assertDontSee('data-test="photo-credit"', false)
            ->assertDontSee('Demo photo:');
    }

    public function test_thumb_url_falls_back_to_the_full_image(): void
    {
        $image = new CarImage(['path' => 'cars/1/cover.svg']);

        $this->assertSame($image->url(), $image->thumb_url);
    }

    public function test_car_cards_use_cover_thumbnails_and_never_full_size_car_photos(): void
    {
        $this->seed();

        foreach (['/', '/cars', '/cars?make=Toyota'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#storage/photos/cars/[a-z0-9-]+/thumbs/1\.jpg#', $html, "{$url} shows no cover thumbnails");
            $this->assertSame(0, preg_match('#storage/photos/cars/[a-z0-9-]+/\d\.jpg#', $html), "{$url} loads a full-size car photo");
            $this->assertSame(0, preg_match('#storage/photos/cars/[a-z0-9-]+/thumbs/[234]\.jpg#', $html), "{$url} shows a non-cover photo on a card");
            $this->assertStringContainsString('loading="lazy"', $html);
        }
    }

    public function test_hero_slides_use_the_photos_with_credits(): void
    {
        $this->seed();

        $this->assertSame(
            ['photos/hero/hero-2.jpg', 'photos/hero/hero-1.jpg', 'photos/hero/hero-4.jpg'],
            HeroSlide::showing(HeroPage::Home)->pluck('image_path')->all()
        );
        $this->assertSame(['photos/hero/hero-3.jpg'], HeroSlide::showing(HeroPage::Cars)->pluck('image_path')->all());
        $this->assertSame(['photos/hero/hero-5.jpg'], HeroSlide::showing(HeroPage::Guides)->pluck('image_path')->all());
        $this->assertSame(0, HeroSlide::where('image_path', 'like', 'hero/seed/%')->count());
        $this->assertTrue(HeroSlide::all()->every->hasCredit());

        $this->get('/')->assertOk()
            ->assertSee(asset('storage/photos/hero/hero-2.jpg'), false)
            ->assertSee('data-test="hero-credit"', false)
            ->assertSee('Zenith Wogwugwu');
        $this->get('/cars')->assertOk()->assertSee(asset('storage/photos/hero/hero-3.jpg'), false)->assertSee('Crosby Hinze');
        $this->get('/guides')->assertOk()->assertSee(asset('storage/photos/hero/hero-5.jpg'), false)->assertSee('Liam Shaw');
    }

    public function test_guides_and_home_sections_show_their_photos(): void
    {
        $this->seed();

        $post = Post::where('slug', 'how-car-swapping-works-on-autoswap')->first();
        $this->assertSame('photos/guides/guide-swap.jpg', $post->cover);
        $this->assertSame('Rana Singh', $post->cover_credit_name);
        $this->assertSame(4, Post::where('cover', 'like', 'photos/guides/%')->count());

        $this->get('/guides')->assertOk()->assertSee('storage/photos/guides/thumbs/', false)->assertSee('data-test="guide-cover"', false);
        $this->get(route('guides.show', $post))->assertOk()
            ->assertSee('data-test="guide-hero-cover"', false)
            ->assertSee('Rana Singh')
            ->assertSee('https://unsplash.com/photos/vDVX6Ry0eWo', false);

        $this->get('/')->assertOk()
            ->assertSee('storage/photos/sections/thumbs/buy.jpg', false)
            ->assertSee('storage/photos/sections/thumbs/sell.jpg', false)
            ->assertSee('storage/photos/sections/thumbs/swap.jpg', false)
            ->assertSee('storage/photos/sections/cta.jpg', false)
            ->assertSee('storage/photos/sections/thumbs/app.jpg', false)
            ->assertSee('storage/photos/guides/thumbs/', false)
            ->assertSee('Fortune Vieyra');
    }

    public function test_home_sections_fall_back_without_photos(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('storage/photos/sections', false)
            ->assertSee('data-test="app-banner"', false);
    }

    public function test_photo_credits_page_lists_every_set_photo_grouped_by_listing(): void
    {
        $this->seed();

        $html = $this->get('/photo-credits')->assertOk()
            ->assertSee('Photos from Unsplash, used under the Unsplash License')
            ->assertSee('https://unsplash.com/license', false)
            ->assertSee('Kevin Bonilla')            // Camry set
            ->assertSee('Cambo Auto')               // Carnival set
            ->assertSee('Isaac Mitchell')           // Tacoma set
            ->assertSee('Václav Pechar')            // black GLE Coupe set
            ->assertSee('Zenith Wogwugwu')          // hero
            ->assertSee('Rob Dean')                 // guide
            ->assertSee('Olumide Bamgbelu')         // section
            ->assertSee('https://unsplash.com/@kevinography', false)
            ->assertSee('storage/photos/cars/kia-carnival-2022/thumbs/4.jpg', false)
            ->assertDontSee('Jigar Patel')          // old toyota-camry-3, never used
            ->assertDontSee('Frederick Shaw')       // old toyota-camry-2 single photo, removed
            ->assertDontSee('proudlyswazi')         // hiace
            ->assertDontSee('A n v e s h')          // pilot
            ->assertDontSee('storage/photos/cars/thumbs/', false)
            ->getContent();

        // One group per listing, with its title and link, and every photo in use.
        $this->assertSame(25, substr_count($html, 'data-test="credit-listing"'));
        $carnival = $this->car('Kia', 'Carnival', 2022);
        $this->assertStringContainsString('href="'.route('cars.show', $carnival).'"', $html);
        $this->assertStringContainsString('>2022 Kia Carnival</a>', $html);
        $carPhotos = CarImage::where('path', 'like', 'photos/cars/%')->count();
        $others = HeroSlide::where('image_path', 'like', 'photos/%')->count() + Post::where('cover', 'like', 'photos/%')->count() + count(DemoPhotos::SECTIONS);
        $this->assertSame($carPhotos + $others, substr_count($html, 'data-test="credit-item"'));

        $this->get('/')->assertSee(route('photo-credits'), false);
    }

    public function test_demo_photos_seeder_upgrades_an_existing_database_and_is_idempotent(): void
    {
        $this->seed();
        $aisha = User::where('email', 'aisha@example.com')->first();

        // Put a few listings back the way the old seed data had them.
        $carnival = $this->car('Kia', 'Carnival', 2022);
        $carnival->images()->delete();
        $carnival->forceFill(['make' => 'Toyota', 'model' => 'Sienna', 'year' => 2014, 'title' => '2014 Toyota Sienna', 'slug' => 'old-sienna', 'color' => 'Silver', 'description' => 'Old Sienna text'])->save();
        Storage::disk('public')->put('photos/cars/toyota-sienna-1.jpg', 'old');
        $carnival->images()->create(['path' => 'photos/cars/toyota-sienna-1.jpg', 'thumb_path' => 'photos/cars/thumbs/toyota-sienna-1.jpg', 'position' => 0, 'credit_name' => 'Old']);

        $is = $this->car('Lexus', 'IS 350', 2016);
        $is->images()->delete();
        $is->forceFill(['model' => 'ES 350', 'year' => 2020, 'title' => '2020 Lexus ES 350', 'slug' => 'old-es-350'])->save();
        foreach ([0, 1, 2] as $n) {
            Storage::disk('public')->put("cars/{$is->id}/view-{$n}.svg", '<svg/>');
            $is->images()->create(['path' => "cars/{$is->id}/view-{$n}.svg", 'position' => $n]);
        }

        $hiace = $aisha->cars()->create(DatabaseSeeder::attributes(
            ['aisha', 'Toyota', 'Hiace', 2015, CarCondition::NigerianUsed, 16_000_000, 'Kano', 'Kano', 'Bus', 'Diesel', Transmission::Manual, 'White', 156_000, null, false, null, 'active', null], 99
        ));
        Storage::disk('public')->put("cars/{$hiace->id}/cover.svg", '<svg/>');
        $hiace->images()->create(['path' => "cars/{$hiace->id}/cover.svg", 'position' => 0]);

        $this->car('Toyota', 'Hilux', 2019)->delete();

        $this->seed(DemoPhotosSeeder::class);
        $snapshot = fn () => Car::with('images')->orderBy('id')->get()
            ->map(fn (Car $c) => [$c->id, $c->title, $c->slug, $c->color, $c->price, $c->user_id, $c->images->map->only(['id', 'path', 'position', 'credit_name'])->all()])
            ->all();
        $first = $snapshot();
        $this->seed(DemoPhotosSeeder::class);
        $this->assertSame($first, $snapshot(), 'a second run changes nothing');

        $carnival->refresh()->load('images');
        $this->assertSame('2022 Kia Carnival', $carnival->title);
        $this->assertNotSame('old-sienna', $carnival->slug);
        $this->assertSame('Grey', $carnival->color);
        $this->assertSame('Minivan', $carnival->body_type);
        $this->assertSame(45_000_000 * 100, $carnival->price);
        $this->assertCount(4, $carnival->images);
        Storage::disk('public')->assertMissing('photos/cars/toyota-sienna-1.jpg');

        $is->refresh()->load('images');
        $this->assertSame('2016 Lexus IS 350', $is->title);
        $this->assertSame('Silver', $is->color);
        $this->assertSame(['photos/cars/lexus-is-350-2016/1.jpg', 'photos/cars/lexus-is-350-2016/2.jpg', 'photos/cars/lexus-is-350-2016/3.jpg'], $is->images->pluck('path')->all());
        Storage::disk('public')->assertMissing("cars/{$is->id}/view-1.svg");

        $this->assertNull(Car::find($hiace->id));
        $this->assertSame(0, CarImage::where('car_id', $hiace->id)->count());
        Storage::disk('public')->assertMissing("cars/{$hiace->id}/cover.svg");

        $this->assertNotNull($this->car('Toyota', 'Hilux', 2019));
        $this->assertSame(25, Car::count());
        $this->assertTrue(Car::withCount('images')->get()->every(fn ($c) => $c->images_count >= 3 && $c->images_count <= 4));
        $this->assertSame(5, HeroSlide::count());
    }
}
