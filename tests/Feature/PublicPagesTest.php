<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Post;
use App\Models\User;
use App\Support\RecentlyViewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Interim car pages, recently viewed tracking and guides. */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cars_index_filters_by_query_params(): void
    {
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Camry', 'title' => 'Swap Camry', 'open_to_swap' => true]);
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'title' => 'Plain Corolla']);
        Car::factory()->create(['make' => 'Honda', 'model' => 'Accord', 'title' => 'Some Accord']);

        $this->get('/cars?make=Toyota')->assertOk()
            ->assertSee('Swap Camry')->assertSee('Plain Corolla')->assertDontSee('Some Accord');

        $this->get('/cars?make=Toyota&open_to_swap=1')->assertOk()
            ->assertSee('Swap Camry')->assertDontSee('Plain Corolla');

        // Non-numeric prices are ignored rather than erroring.
        $this->get('/cars?max_price=abc')->assertOk()->assertSee('Some Accord')->assertSee('Plain Corolla');
    }

    public function test_cars_index_price_filters_are_in_naira(): void
    {
        Car::factory()->create(['title' => 'Cheap Car', 'price' => 400_000_000]);   // ₦4M
        Car::factory()->create(['title' => 'Mid Car', 'price' => 1_500_000_000]);   // ₦15M

        $this->get('/cars?max_price=5000000')->assertOk()->assertSee('Cheap Car')->assertDontSee('Mid Car');
        $this->get('/cars?min_price=10000000&max_price=20000000')->assertOk()->assertSee('Mid Car')->assertDontSee('Cheap Car');
    }

    public function test_car_page_shows_details_counts_views_and_seller_whatsapp(): void
    {
        $seller = User::factory()->create(['whatsapp' => '08031234567']);
        $car = Car::factory()->for($seller, 'seller')->create(['title' => '2019 Lexus RX 350', 'views' => 5, 'price' => 3_850_000_000]);

        $this->get(route('cars.show', $car))
            ->assertOk()
            ->assertSee('2019 Lexus RX 350')
            ->assertSee('₦38,500,000')
            ->assertSee('Chat seller on WhatsApp')
            ->assertSee('https://wa.me/2348031234567?text=', false);

        $this->assertSame(6, $car->fresh()->views);
    }

    public function test_car_page_hides_whatsapp_when_seller_has_none(): void
    {
        $car = Car::factory()->for(User::factory()->create(['whatsapp' => null]), 'seller')->create();

        $this->get(route('cars.show', $car))->assertOk()->assertDontSee('Chat seller on WhatsApp');
    }

    public function test_hidden_cars_are_not_found_for_the_public(): void
    {
        $inactive = Car::factory()->status(CarStatus::Inactive)->create();

        $this->get(route('cars.show', $inactive))->assertNotFound();
        $this->get('/cars/does-not-exist')->assertNotFound();

        // ...but the owner can still open their inactive listing.
        $this->actingAs($inactive->seller)->get(route('cars.show', $inactive))->assertOk();
    }

    public function test_viewing_cars_records_recently_viewed_in_session(): void
    {
        $cars = Car::factory()->count(10)->create();

        $this->get(route('cars.show', $cars[0]));
        $this->get(route('cars.show', $cars[1]));
        $this->get(route('cars.show', $cars[0])); // revisit moves it to the front without duplicating

        $this->assertSame([$cars[0]->id, $cars[1]->id], session(RecentlyViewed::KEY));

        foreach ($cars as $car) {
            $this->get(route('cars.show', $car));
        }

        $ids = session(RecentlyViewed::KEY);
        $this->assertCount(RecentlyViewed::LIMIT, $ids);
        $this->assertSame($cars[9]->id, $ids[0]);
        $this->assertNotContains($cars[0]->id, $ids);
    }

    public function test_home_shows_recently_viewed_strip_after_viewing_a_car(): void
    {
        $car = Car::factory()->create(['title' => 'Viewed Highlander']);

        $this->get('/')->assertDontSee('data-test="recently-viewed"', false);

        $this->get(route('cars.show', $car));

        $this->get('/')->assertOk()->assertSee('data-test="recently-viewed"', false)->assertSee('Viewed Highlander');
    }

    public function test_guides_pages(): void
    {
        $post = Post::create([
            'title' => 'How car swapping works',
            'excerpt' => 'Step by step.',
            'body' => "## Step one\n\nList your car.<script>alert(1)</script>",
            'published_at' => now()->subDay(),
        ]);
        $draft = Post::create(['title' => 'Draft guide', 'excerpt' => 'x', 'body' => 'x', 'published_at' => null]);

        $this->get('/guides')->assertOk()->assertSee('How car swapping works')->assertDontSee('Draft guide');

        $this->get('/guides/'.$post->slug)->assertOk()
            ->assertSee('<h2>Step one</h2>', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get('/guides/'.$draft->slug)->assertNotFound();
    }
}
