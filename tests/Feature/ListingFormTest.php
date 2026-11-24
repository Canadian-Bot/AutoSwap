<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\Support\TestImages;
use Tests\TestCase;

class ListingFormTest extends TestCase
{
    use RefreshDatabase, TestImages;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local'); // Livewire temporary uploads
    }

    private function seller(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['verified_at' => now()])->save();

        return $user;
    }

    /** @param  list<UploadedFile>|null  $photos */
    private function filled($component, ?array $photos = null)
    {
        return $component
            ->set('make', 'Toyota')
            ->set('model', 'Camry')
            ->set('year', '2018')
            ->set('condition', CarCondition::ForeignUsed->value)
            ->set('body_type', 'Sedan')
            ->set('transmission', 'automatic')
            ->set('fuel_type', 'Petrol')
            ->set('color', 'Black')
            ->set('mileage', '85,000')
            ->set('price', '18,500,000')
            ->set('state', 'Lagos')
            ->set('city', 'Ikeja')
            ->set('description', 'Clean Tokunbo Camry, full service history, cold AC, no faults at all.')
            ->set('uploads', $photos ?? [$this->photo('front.jpg'), $this->photo('back.jpg'), $this->photo('side.jpg')])
            ->set('confirm', true);
    }

    /** An active listing owned by $seller with $n uploaded photos (real files under listings/). */
    private function liveCar(User $seller, int $n = 3, array $attrs = []): Car
    {
        $car = Car::factory()->create(array_merge([
            'user_id' => $seller->id, 'make' => 'Toyota', 'model' => 'Camry', 'year' => 2018,
            'price' => 1_850_000_000, 'previous_price' => null, 'status' => CarStatus::Active,
            'description' => 'Clean Tokunbo Camry, full service history, cold AC, no faults at all.',
            'body_type' => 'Sedan', 'fuel_type' => 'Petrol', 'state' => 'Lagos', 'city' => 'Ikeja',
            'vin' => null,
        ], $attrs));

        for ($i = 1; $i <= $n; $i++) {
            $path = "listings/{$car->id}/p{$i}.jpg";
            $thumb = "listings/{$car->id}/thumbs/p{$i}.jpg";
            Storage::disk('public')->put($path, 'img');
            Storage::disk('public')->put($thumb, 'img');
            $car->images()->create(['path' => $path, 'thumb_path' => $thumb, 'position' => $i]);
        }

        return $car;
    }

    public function test_verified_seller_creates_a_pending_listing_with_processed_photos(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller);

        $this->filled(Volt::test('sell.listing-form'))
            ->assertSee('3 / 10 photos')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'pending')
            ->assertSee('Submitted for review');

        $car = Car::sole();
        $this->assertSame($seller->id, $car->user_id);
        $this->assertSame(CarStatus::Pending, $car->status);
        $this->assertNotNull($car->submitted_at);
        $this->assertFalse($car->featured);
        $this->assertSame(0, $car->views);
        $this->assertSame('2018 Toyota Camry', $car->title);
        $this->assertSame(1_850_000_000, $car->price, '₦18,500,000 is stored in kobo');
        $this->assertSame(85_000, $car->mileage_km);

        $images = $car->images()->get();
        $this->assertCount(3, $images);
        $this->assertSame([1, 2, 3], $images->pluck('position')->all());
        $this->assertSame('2018 Toyota Camry, photo 1', $images[0]->alt);

        $disk = Storage::disk('public');
        foreach ($images as $image) {
            $this->assertMatchesRegularExpression("#^listings/{$car->id}/[0-9a-f-]{36}\.jpg$#", $image->path);
            $this->assertMatchesRegularExpression("#^listings/{$car->id}/thumbs/[0-9a-f-]{36}\.jpg$#", $image->thumb_path);
            $disk->assertExists([$image->path, $image->thumb_path]);
            $this->assertSame([400, 267], array_slice(getimagesize($disk->path($image->thumb_path)), 0, 2));
            $this->assertSame(IMAGETYPE_JPEG, getimagesize($disk->path($image->path))[2]);
        }

        // Not public yet.
        auth()->logout();
        $this->get(route('cars.show', $car))->assertNotFound();
    }

    public function test_uploaded_gps_exif_is_stripped(): void
    {
        $this->actingAs($this->seller());
        $tmp = tempnam(sys_get_temp_dir(), 'gps').'.jpg';
        $this->makeJpegWithGps($tmp, 1000, 750);
        $this->assertArrayHasKey('GPS', exif_read_data($tmp, null, true));

        $gps = UploadedFile::fake()->createWithContent('phone.jpg', file_get_contents($tmp));

        $this->filled(Volt::test('sell.listing-form'), [$gps, $this->photo('b.jpg'), $this->photo('c.jpg')])
            ->call('submit')
            ->assertHasNoErrors();

        $first = Car::sole()->images()->first();
        $exif = @exif_read_data(Storage::disk('public')->path($first->path), null, true) ?: [];
        $this->assertArrayNotHasKey('GPS', $exif);
        $this->assertArrayNotHasKey('GPSLatitude', $exif['EXIF'] ?? []);
        @unlink($tmp);
    }

    public function test_photo_count_rules(): void
    {
        $this->actingAs($this->seller());

        // Fewer than 3
        $this->filled(Volt::test('sell.listing-form'), [$this->photo('a.jpg'), $this->photo('b.jpg')])
            ->call('submit')
            ->assertHasErrors(['order' => 'min']);
        $this->assertSame(0, Car::count());

        // More than 10: the extra photo is not added
        $eleven = array_map(fn ($i) => $this->photo("p{$i}.jpg", 800, 600), range(1, 11));
        $component = Volt::test('sell.listing-form')->set('uploads', $eleven)->assertHasErrors('uploads');
        $this->assertCount(10, $component->get('order'));
        $component->assertSee('10 / 10 photos');
    }

    public function test_bad_files_are_rejected(): void
    {
        $this->actingAs($this->seller());

        $component = Volt::test('sell.listing-form')
            ->set('uploads', [
                $this->photo('huge.jpg')->size(6000),                                   // 6MB
                UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),     // not an image
                UploadedFile::fake()->create('fake.jpg', 100, 'image/jpeg'),           // claims JPEG, isn't one
                $this->photo('tiny.jpg', 500, 400),                                     // too small
                $this->photo('ok.jpg'),
            ])
            ->assertHasErrors('uploads');

        $errors = $component->errors()->get('uploads');
        $this->assertCount(4, $errors);
        $this->assertStringContainsString('huge.jpg is bigger than 5MB', implode(' ', $errors));
        $this->assertStringContainsString('notes.pdf', implode(' ', $errors));
        $this->assertStringContainsString('too small', implode(' ', $errors));
        $this->assertCount(1, $component->get('order'), 'only the good photo is kept');
    }

    public function test_reorder_and_cover_set_positions(): void
    {
        $this->actingAs($this->seller());

        $component = $this->filled(Volt::test('sell.listing-form'), [$this->photo('one.jpg'), $this->photo('two.jpg'), $this->photo('three.jpg'), $this->photo('four.jpg')]);
        [$one, $two, $three, $four] = $component->get('order');

        $component->call('makeCover', $three)        // three, one, two, four
            ->call('movePhoto', $four, -1)           // three, one, four, two
            ->call('removePhoto', $one);             // three, four, two
        $this->assertSame([$three, $four, $two], $component->get('order'));

        $component->call('submit')->assertHasNoErrors();

        $this->assertCount(3, Car::sole()->images);
        $this->assertSame([1, 2, 3], Car::sole()->images->pluck('position')->all());
    }

    public function test_draft_is_saved_inactive_and_not_submitted(): void
    {
        $this->actingAs($this->seller());

        $this->filled(Volt::test('sell.listing-form'), [$this->photo()])
            ->set('description', '')
            ->set('confirm', false)
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'draft');

        $car = Car::sole();
        $this->assertSame(CarStatus::Inactive, $car->status);
        $this->assertNull($car->submitted_at);
    }

    public function test_submit_requires_confirmation_and_valid_fields(): void
    {
        $this->actingAs($this->seller());

        $this->filled(Volt::test('sell.listing-form'))
            ->set('confirm', false)
            ->set('price', '5,000')
            ->set('vin', 'ABC')
            ->set('description', 'Too short')
            ->set('year', '1960')
            ->call('submit')
            ->assertHasErrors(['confirm' => 'accepted', 'price' => 'between', 'vin' => 'regex', 'description' => 'min', 'year' => 'between']);

        $this->assertSame(0, Car::count());
    }

    public function test_suggested_price_range_from_similar_cars(): void
    {
        $this->actingAs($this->seller());
        Car::factory()->count(3)->sequence(['price' => 1_700_000_000], ['price' => 1_800_000_000], ['price' => 1_900_000_000])
            ->create(['make' => 'Toyota', 'model' => 'Camry', 'year' => 2018, 'condition' => CarCondition::ForeignUsed]);

        Volt::test('sell.listing-form')
            ->assertDontSee('data-test="price-suggestion"', false)
            ->set('make', 'Toyota')->set('model', 'Camry')->set('year', '2018')->set('condition', 'foreign_used')
            ->assertSee('data-test="price-suggestion"', false)
            ->assertSee('Similar cars on AutoSwap');
    }

    public function test_editing_photos_of_a_live_car_sends_it_back_to_review(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller);
        $this->actingAs($seller);

        $this->get(route('sell.edit', $car))->assertOk()->assertSee('Changes go live after review');

        Volt::test('sell.listing-form', ['car' => $car])
            ->assertSet('price', '18,500,000')
            ->set('uploads', [$this->photo('new.jpg')])
            ->set('confirm', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'pending');

        $car->refresh();
        $this->assertSame(CarStatus::Pending, $car->status);
        $this->assertCount(4, $car->images);
    }

    public function test_lowering_the_price_keeps_a_live_car_active_with_a_price_drop(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller);
        $this->actingAs($seller);

        Volt::test('sell.listing-form', ['car' => $car])
            ->set('price', '17,000,000')
            ->set('confirm', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'live');

        $car->refresh();
        $this->assertSame(CarStatus::Active, $car->status);
        $this->assertSame(1_700_000_000, $car->price);
        $this->assertSame(1_850_000_000, $car->previous_price);
        $this->assertTrue($car->hasPriceDrop());

        // Raising it goes back to review and ends the price-drop badge.
        Volt::test('sell.listing-form', ['car' => $car])->set('price', '19,000,000')->set('confirm', true)->call('submit');
        $this->assertSame(CarStatus::Pending, $car->fresh()->status);
        $this->assertNull($car->fresh()->previous_price);
        $this->assertFalse($car->fresh()->hasPriceDrop());
    }

    public function test_rejected_listing_shows_the_reason_and_can_be_resubmitted(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 3, ['status' => CarStatus::Rejected]);
        $car->forceFill(['rejection_reason' => 'Photos are too dark.'])->save();
        $this->actingAs($seller);

        $this->get(route('sell.edit', $car))->assertOk()->assertSee('Photos are too dark.');
        $this->get(route('my.listings'))->assertOk()->assertSee('Photos are too dark.');

        Volt::test('sell.listing-form', ['car' => $car])->set('confirm', true)->call('submit')->assertHasNoErrors();

        $car->refresh();
        $this->assertSame(CarStatus::Pending, $car->status);
        $this->assertNull($car->rejection_reason);
    }

    public function test_removing_a_photo_on_edit_deletes_its_files(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 4);
        $this->actingAs($seller);
        $gone = $car->images()->orderBy('position')->first();

        Volt::test('sell.listing-form', ['car' => $car])
            ->call('removePhoto', 'e'.$gone->id)
            ->set('confirm', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertNull(CarImage::find($gone->id));
        Storage::disk('public')->assertMissing([$gone->path, $gone->thumb_path]);
        $this->assertCount(3, $car->fresh()->images);
        $this->assertSame(CarStatus::Pending, $car->fresh()->status);
    }

    public function test_deleting_an_image_removes_its_files_but_not_shared_demo_photos(): void
    {
        $car = Car::factory()->create();
        $disk = Storage::disk('public');
        $disk->put('listings/9/a.jpg', 'x');
        $disk->put('listings/9/thumbs/a.jpg', 'x');
        $disk->put('photos/cars/demo/1.jpg', 'x');
        $disk->put('photos/cars/demo/thumbs/1.jpg', 'x');

        $upload = $car->images()->create(['path' => 'listings/9/a.jpg', 'thumb_path' => 'listings/9/thumbs/a.jpg']);
        $demo = $car->images()->create(['path' => 'photos/cars/demo/1.jpg', 'thumb_path' => 'photos/cars/demo/thumbs/1.jpg']);

        $upload->delete();
        $demo->delete();

        $disk->assertMissing(['listings/9/a.jpg', 'listings/9/thumbs/a.jpg']);
        $disk->assertExists(['photos/cars/demo/1.jpg', 'photos/cars/demo/thumbs/1.jpg']);
    }

    public function test_another_user_cannot_edit(): void
    {
        $car = $this->liveCar($this->seller());
        $intruder = $this->seller();

        $this->actingAs($intruder)->get(route('sell.edit', $car))->assertForbidden();

        $this->actingAs($intruder);
        Volt::test('sell.listing-form', ['car' => $car])->assertForbidden();

        // Sold cars can't be edited by the owner either.
        $car->forceFill(['status' => CarStatus::Sold])->save();
        $this->actingAs($car->seller)->get(route('sell.edit', $car))->assertForbidden();
    }

    public function test_actions_recheck_authorisation(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller);
        $component = $this->filled(Volt::test('sell.listing-form'));

        // Verification is revoked while the form is open: the next action is refused.
        $seller->forceFill(['verified_at' => null])->save();
        $this->actingAs($seller->fresh());

        $component->call('submit')->assertForbidden();
        $this->assertSame(0, Car::count());
    }

    public function test_daily_submission_limit(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller);

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit('listing-submissions:'.$seller->id, 86400);
        }

        $this->filled(Volt::test('sell.listing-form'))
            ->call('submit')
            ->assertHasErrors('form')
            ->assertSee('limit of 10 submissions a day');

        $this->assertSame(0, Car::count());
    }

    public function test_protected_fields_cannot_be_injected(): void
    {
        $seller = $this->seller();
        $other = User::factory()->create();
        $this->actingAs($seller);

        $component = $this->filled(Volt::test('sell.listing-form'));

        foreach (['user_id' => $other->id, 'status' => 'active', 'featured' => true, 'views' => 999, 'approved_at' => now()->toDateTimeString()] as $field => $value) {
            try {
                $component->set($field, $value);
            } catch (\Throwable) {
                // Not a property of the form: Livewire refuses it.
            }
        }

        // Locked properties can't be changed from the browser either.
        foreach (['carId' => 999, 'savedAs' => 'live'] as $field => $value) {
            try {
                $component->set($field, $value);
                $this->fail("{$field} should be locked");
            } catch (\Throwable $e) {
                $this->assertStringContainsString('locked', strtolower($e->getMessage()));
            }
        }

        $component->call('submit')->assertHasNoErrors();

        $car = Car::sole();
        $this->assertSame($seller->id, $car->user_id);
        $this->assertSame(CarStatus::Pending, $car->status);
        $this->assertFalse($car->featured);
        $this->assertSame(0, $car->views);
        $this->assertNull($car->approved_at);
    }

    /** @return array<string, array{0:string, 1:mixed}> */
    public static function moderatedEdits(): array
    {
        return [
            'swap preferences' => ['swap_preferences', 'Now open to a Lexus RX swap only.'],
            'mileage' => ['mileage', '86,000'],
            'condition' => ['condition', 'nigerian_used'],
            'colour' => ['color', 'Wine Red'],
            'city' => ['city', 'Lekki'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('moderatedEdits')]
    public function test_any_moderated_change_sends_a_live_car_back_to_review(string $field, mixed $value): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 3, ['open_to_swap' => true, 'swap_preferences' => 'Open to SUVs.', 'mileage_km' => 85_000, 'color' => 'Black', 'condition' => CarCondition::ForeignUsed]);
        $this->actingAs($seller);

        Volt::test('sell.listing-form', ['car' => $car])
            ->set($field, $value)
            ->set('confirm', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'pending');

        $this->assertSame(CarStatus::Pending, $car->fresh()->status);
    }

    public function test_reordering_photos_keeps_a_live_car_live(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 3, ['mileage_km' => 85_000]);
        $this->actingAs($seller);
        $last = $car->images()->orderByDesc('position')->first();

        Volt::test('sell.listing-form', ['car' => $car])
            ->call('makeCover', 'e'.$last->id)
            ->set('confirm', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('savedAs', 'live');

        $this->assertSame(CarStatus::Active, $car->fresh()->status);
        $this->assertSame($last->id, $car->fresh()->images->first()->id);
    }

    public function test_price_cuts_over_30_percent_go_back_to_review(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller);

        // 18.5M -> 13M is a 29.7% cut: stays live.
        $small = $this->liveCar($seller, 3, ['mileage_km' => 85_000]);
        Volt::test('sell.listing-form', ['car' => $small])->set('price', '13,000,000')->set('confirm', true)->call('submit')->assertHasNoErrors();
        $this->assertSame(CarStatus::Active, $small->fresh()->status);
        $this->assertSame(1_850_000_000, $small->fresh()->previous_price);

        // 18.5M -> 9.25M is a 50% cut: back to review.
        $big = $this->liveCar($seller, 3, ['mileage_km' => 85_000]);
        Volt::test('sell.listing-form', ['car' => $big])->set('price', '9,250,000')->set('confirm', true)->call('submit')->assertHasNoErrors();
        $this->assertSame(CarStatus::Pending, $big->fresh()->status);
    }

    public function test_save_draft_on_a_live_car_uses_the_full_submit_rules(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 1, ['mileage_km' => 85_000]);
        $this->actingAs($seller);

        Volt::test('sell.listing-form', ['car' => $car])
            ->call('saveDraft')
            ->assertHasErrors(['order' => 'min', 'confirm' => 'accepted']);

        $this->assertSame(CarStatus::Active, $car->fresh()->status, 'a live car never becomes a draft');
    }

    public function test_reserved_cars_are_locked_with_a_reason(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 3, ['status' => CarStatus::Reserved]);
        $this->actingAs($seller);

        $this->get(route('sell.edit', $car))->assertOk()
            ->assertSee('data-test="edit-locked"', false)
            ->assertSee('This car is reserved by a buyer; contact support to change it.')
            ->assertDontSee('data-test="listing-form"', false);

        $this->get(route('cars.show', $car))->assertOk()->assertDontSee('data-test="edit-listing"', false);
        $this->get(route('my.listings'))->assertOk()->assertDontSee(route('sell.edit', $car), false);

        // Actions are refused even if called directly.
        Volt::test('sell.listing-form', ['car' => $car])->call('submit')->assertForbidden();
        $this->assertSame(CarStatus::Reserved, $car->fresh()->status);
    }

    public function test_other_make_keeps_the_sellers_casing(): void
    {
        $this->actingAs($this->seller());

        $this->filled(Volt::test('sell.listing-form'))->set('make', 'other')->set('customMake', 'BYD')->call('submit')->assertHasNoErrors();
        $this->filled(Volt::test('sell.listing-form'))->set('make', 'other')->set('customMake', 'chery')->call('submit')->assertHasNoErrors();

        $this->assertSame(['BYD', 'Chery'], Car::orderBy('id')->pluck('make')->all());
    }

    public function test_heic_photos_get_a_helpful_message(): void
    {
        $this->actingAs($this->seller());

        $component = Volt::test('sell.listing-form')
            ->set('uploads', [UploadedFile::fake()->create('IMG_0001.HEIC', 500, 'image/heic')])
            ->assertHasErrors('uploads');

        $this->assertStringContainsString("iPhone HEIC photos aren't supported", implode(' ', $component->errors()->get('uploads')));
        $this->assertStringContainsString('Most Compatible', implode(' ', $component->errors()->get('uploads')));
        $this->assertSame([], $component->get('order'));
    }

    public function test_deleting_a_car_removes_its_photo_folder_even_via_cascade(): void
    {
        $car = $this->liveCar($this->seller(), 3);
        Storage::disk('public')->put('photos/cars/demo/1.jpg', 'x');

        $car->delete(); // image rows go by DB cascade, without model events

        $this->assertSame([], Storage::disk('public')->allFiles('listings/'.$car->id));
        Storage::disk('public')->assertExists('photos/cars/demo/1.jpg');
    }

    public function test_deleting_the_account_removes_listing_files(): void
    {
        $seller = $this->seller();
        $car = $this->liveCar($seller, 3);
        $this->assertNotEmpty(Storage::disk('public')->allFiles('listings/'.$car->id));
        $this->actingAs($seller);

        Volt::test('settings.delete-user-form')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertHasNoErrors();

        $this->assertNull(User::find($seller->id));
        $this->assertNull(Car::find($car->id));
        $this->assertSame([], Storage::disk('public')->allFiles('listings/'.$car->id));
    }

    public function test_image_processing_failure_leaves_no_files_or_rows(): void
    {
        $this->actingAs($this->seller());
        $this->mock(\App\Support\ImageProcessor::class, function ($mock) {
            $mock->shouldReceive('inspect')->andReturn([1200, 800]);
            $calls = 0;
            $mock->shouldReceive('process')->andReturnUsing(function ($src, $path, $thumb) use (&$calls) {
                if (++$calls === 3) {
                    throw \App\Support\InvalidImageException::unreadable();
                }
                Storage::disk('public')->put($path, 'x');
                Storage::disk('public')->put($thumb, 'x');

                return ['path' => $path, 'thumb_path' => $thumb];
            });
        });

        $this->filled(Volt::test('sell.listing-form'))->call('submit')->assertHasErrors('uploads');

        $this->assertSame(0, Car::count());
        $this->assertSame([], Storage::disk('public')->allFiles('listings'));
    }
}
