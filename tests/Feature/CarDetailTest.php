<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarDetailTest extends TestCase
{
    use RefreshDatabase;

    private function car(array $attrs = []): Car
    {
        return Car::factory()->create(array_merge([
            'make' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'title' => null,
            'price' => 2_150_000_000, 'previous_price' => null, 'vin' => '4T1BF1FK5CU123456',
            'condition' => CarCondition::ForeignUsed, 'state' => 'Lagos', 'city' => 'Lekki',
            'open_to_swap' => false, 'swap_preferences' => null, 'body_type' => 'Sedan', 'color' => 'Black',
        ], $attrs));
    }

    public function test_detail_page_shows_specs_badges_price_and_seller(): void
    {
        $seller = User::factory()->create(['name' => 'Lekki Auto Hub']);
        $seller->forceFill(['verified_at' => now()])->save();
        $car = $this->car(['user_id' => $seller->id, 'previous_price' => 2_300_000_000, 'mileage_km' => 48_000]);
        $this->car(['user_id' => $seller->id, 'title' => 'Another From Hub']);

        $this->get(route('cars.show', $car))->assertOk()
            ->assertSee('<title>2020 Toyota Camry for ₦21,500,000 in Lekki, Lagos · AutoSwap</title>', false)
            ->assertSee('data-test="specs"', false)
            ->assertSee('48,000 km')->assertSee('Foreign Used (Tokunbo)')->assertSee('Lekki, Lagos')
            ->assertSee('4T1••••••••••3456')->assertDontSee('4T1BF1FK5CU123456')
            ->assertSee('₦21,500,000')->assertSee('₦23,000,000')->assertSee('Price drop 7%')
            ->assertSee('Verified seller')
            ->assertSee('data-test="seller-card"', false)
            ->assertSee('Lekki Auto Hub')->assertSee('2 active listings')
            ->assertSee(route('cars.index', ['seller' => $seller->id]), false)
            ->assertSee('data-test="more-from-seller"', false)->assertSee('Another From Hub')
            ->assertSee('data-test="safety"', false)
            ->assertSee('data-test="loan-mini"', false)->assertSee('loanMini(21500000)', false);
    }

    public function test_json_ld_and_open_graph_tags(): void
    {
        $car = $this->car();
        CarImage::create(['car_id' => $car->id, 'path' => 'cars/x/cover.svg', 'position' => 0]);

        $html = $this->get(route('cars.show', $car))->assertOk()
            ->assertSee('<meta property="og:title" content="2020 Toyota Camry · ₦21,500,000">', false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/cars/x/cover.svg').'">', false)
            ->assertSee('<meta property="product:price:currency" content="NGN">', false)
            ->getContent();

        $this->assertTrue((bool) preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m), 'JSON-LD missing');
        $ld = json_decode($m[1], true);
        $this->assertSame('Car', $ld['@type']);
        $this->assertSame('Toyota', $ld['brand']['name']);
        $this->assertSame('Offer', $ld['offers']['@type']);
        $this->assertSame('NGN', $ld['offers']['priceCurrency']);
        $this->assertEquals(21_500_000, $ld['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $ld['offers']['availability']);
        $this->assertSame('4T1••••••••••3456', $ld['vehicleIdentificationNumber']);
    }

    public function test_swap_card_and_button_only_when_open_to_swap(): void
    {
        $plain = $this->car();
        $swappable = $this->car(['open_to_swap' => true, 'swap_preferences' => 'Lexus ES 2019+ only']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('cars.show', $plain))->assertOk()
            ->assertDontSee('data-test="swap-card"', false)
            ->assertDontSee('data-test="action-swap"', false)
            ->assertDontSee('data-test="modal-swap"', false);

        $this->actingAs($user)->get(route('cars.show', $swappable))->assertOk()
            ->assertSee('data-test="swap-card"', false)->assertSee('Lexus ES 2019+ only')
            ->assertSee('data-test="action-swap"', false)
            ->assertSee('data-test="modal-swap"', false);
    }

    public function test_swap_modal_lists_only_the_current_users_active_cars(): void
    {
        $target = $this->car(['open_to_swap' => true]);
        $me = User::factory()->create();
        $this->car(['user_id' => $me->id, 'title' => 'My Active Corolla', 'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2016, 'price' => 980_000_000]);
        $this->car(['user_id' => $me->id, 'title' => 'My Sold Accord', 'status' => CarStatus::Sold]);
        $this->car(['user_id' => $me->id, 'title' => 'My Inactive Elantra', 'status' => CarStatus::Inactive]);
        $this->car(['user_id' => $me->id, 'title' => 'My Reserved Sienna', 'status' => CarStatus::Reserved]);
        $this->car(['title' => 'Someone Elses Pilot']);

        $html = $this->actingAs($me)->get(route('cars.show', $target))->assertOk()->getContent();

        $this->assertTrue((bool) preg_match('#data-test="swap-options">(.*?)</fieldset>#s', $html, $m));
        $this->assertStringContainsString('My Active Corolla', $m[1]);
        $this->assertStringNotContainsString('My Sold Accord', $m[1]);
        $this->assertStringNotContainsString('My Inactive Elantra', $m[1]);
        $this->assertStringNotContainsString('My Reserved Sienna', $m[1]);
        $this->assertStringNotContainsString('Someone Elses Pilot', $m[1]);
        $this->assertStringContainsString('~₦9,800,000', $m[1]); // asking price used when there is not enough valuation data
    }

    public function test_user_without_listings_is_told_to_list_a_car_first(): void
    {
        $target = $this->car(['open_to_swap' => true]);

        $this->actingAs(User::factory()->create())->get(route('cars.show', $target))->assertOk()
            ->assertSee('data-test="swap-no-listings"', false)->assertSee('List a car first');
    }

    public function test_signed_in_buyer_gets_action_modals_with_deposit_amount(): void
    {
        config(['paystack.deposit_percent' => 20]);
        $car = $this->car();

        $this->actingAs(User::factory()->create())->get(route('cars.show', $car))->assertOk()
            ->assertSee('data-test="modal-offer"', false)
            ->assertSee('data-test="modal-pay-deposit"', false)
            ->assertSee('data-test="modal-buy-now"', false)
            ->assertSee('Pay deposit (20%)')
            ->assertSee('₦4,300,000')                 // 20% of ₦21.5M
            ->assertSee('Secure payment by Paystack');

        // Step 4 hooks: every front-end-only submit is marked for the backend work.
        // All three forms (offer, swap, payment) now have real backend integration.
        $js = file_get_contents(resource_path('js/alpine-components.js'));
        $this->assertSame(0, substr_count($js, 'TODO(backend)'));
    }

    public function test_guest_actions_link_to_login_and_come_back(): void
    {
        $car = $this->car(['open_to_swap' => true]);
        $loginLink = route('login.intended', ['to' => '/cars/'.$car->slug]);

        $this->get(route('cars.show', $car))->assertOk()
            ->assertSee(e($loginLink), false)
            ->assertDontSee('data-test="modal-offer"', false);

        $this->get($loginLink)->assertRedirect(route('login'));
        $this->assertSame(url('/cars/'.$car->slug), session('url.intended'));

        // Logging in returns to the car page.
        $user = User::factory()->create();
        \Livewire\Volt\Volt::test('auth.login')
            ->set('email', $user->email)->set('password', 'password')
            ->call('login')
            ->assertRedirect('/cars/'.$car->slug);
    }

    public function test_continue_to_login_rejects_external_redirects(): void
    {
        $this->get('/login/continue?to=//evil.example.com')->assertRedirect(route('login'));
        $this->assertSame(url('/'), session('url.intended'));

        $this->get('/login/continue?to=https://evil.example.com')->assertRedirect(route('login'));
        $this->assertSame(url('/'), session('url.intended'));

        $this->actingAs(User::factory()->create())->get('/login/continue?to=/cars')->assertRedirect('/cars');
    }

    public function test_sold_car_shows_banner_and_disables_actions(): void
    {
        $car = $this->car(['status' => CarStatus::Sold]);

        $html = $this->actingAs(User::factory()->create())->get(route('cars.show', $car))->assertOk()
            ->assertSee('data-test="sold-banner"', false)->assertSee('This car has been sold')
            ->assertDontSee('data-test="modal-offer"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('#<button[^>]*disabled[^>]*data-test="action-offer"|<button[^>]*data-test="action-offer"[^>]*disabled#', $html);
        $this->assertStringContainsString('https://schema.org/SoldOut', $html);
    }

    public function test_reserved_car_explains_and_blocks_payments(): void
    {
        $car = $this->car(['status' => CarStatus::Reserved]);

        $html = $this->actingAs(User::factory()->create())->get(route('cars.show', $car))->assertOk()
            ->assertSee('data-test="reserved-note"', false)->assertSee('Reserved — deposit paid')
            ->assertSee('data-test="modal-offer"', false)            // offers still allowed
            ->assertDontSee('data-test="modal-pay-deposit"', false)  // payments not
            ->getContent();

        $this->assertMatchesRegularExpression('#<button[^>]*data-test="action-deposit"[^>]*disabled|<button[^>]*disabled[^>]*data-test="action-deposit"#', $html);
    }

    public function test_owner_sees_edit_instead_of_buyer_actions_and_views_do_not_count(): void
    {
        $car = $this->car(['views' => 10]);
        $car->seller->forceFill(['verified_at' => now()])->save(); // only verified sellers can edit

        $this->actingAs($car->seller)->get(route('cars.show', $car))->assertOk()
            ->assertSee('Edit listing')->assertSee(route('sell.edit', $car), false)
            ->assertSee('data-test="owner-note"', false)
            ->assertDontSee('data-test="action-offer"', false)
            ->assertDontSee('data-test="modal-offer"', false);

        $this->assertSame(10, $car->fresh()->views);
    }

    public function test_gallery_with_multiple_images_and_placeholder_without(): void
    {
        $car = $this->car();
        foreach ([0, 1, 2] as $p) {
            CarImage::create(['car_id' => $car->id, 'path' => "cars/{$car->id}/{$p}.svg", 'position' => $p]);
        }
        $bare = $this->car();

        $this->get(route('cars.show', $car))->assertOk()
            ->assertSee('data-test="gallery"', false)
            ->assertSee('/ 3', false)
            ->assertSee('Show photo 3')
            ->assertSee('aria-label="Open full-screen photo viewer"', false);

        $this->get(route('cars.show', $bare))->assertOk()
            ->assertSee('data-test="gallery-placeholder"', false)
            ->assertDontSee('data-test="gallery"', false);
    }

    public function test_similar_cars_exclude_the_same_seller(): void
    {
        $car = $this->car();
        $this->car(['title' => 'Similar Camry Elsewhere']);
        $this->car(['user_id' => $car->user_id, 'title' => 'Same Seller Camry']);

        $html = $this->get(route('cars.show', $car))->assertOk()->getContent();
        $this->assertTrue((bool) preg_match('#data-test="similar">(.*?)</section>#s', $html, $m));
        $this->assertStringContainsString('Similar Camry Elsewhere', $m[1]);
        $this->assertStringNotContainsString('Same Seller Camry', $m[1]);
    }

    public function test_detail_page_query_count_does_not_grow_with_images(): void
    {
        $car = $this->car();
        CarImage::create(['car_id' => $car->id, 'path' => 'a.svg', 'position' => 0]);

        \DB::enableQueryLog();
        $this->get(route('cars.show', $car))->assertOk();
        $before = count(\DB::getQueryLog());

        foreach (range(1, 6) as $p) {
            CarImage::create(['car_id' => $car->id, 'path' => "b{$p}.svg", 'position' => $p]);
        }
        \DB::flushQueryLog();
        $this->get(route('cars.show', $car))->assertOk();

        $this->assertSame($before, count(\DB::getQueryLog()));
    }
}
