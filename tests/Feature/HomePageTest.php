<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_home_page_renders_every_section_with_seeded_data(): void
    {
        $this->seed();

        $response = $this->get('/')->assertOk();

        foreach ([
            'live-stats', 'makes', 'featured', 'condition-brand_new', 'condition-foreign_used', 'condition-nigerian_used',
            'body-types', 'budgets', 'price-drops', 'swap-showcase', 'latest', 'loan-calculator', 'states',
            'dealers', 'paystack-strip', 'safety-tips', 'testimonials', 'guides', 'app-banner',
        ] as $section) {
            $response->assertSee('data-test="'.$section.'"', false);
        }

        $response->assertSee('Swap value checker')
            ->assertSee('What is my car worth?')
            ->assertSee('Secure payments by Paystack')
            ->assertSee('How it works')
            ->assertSee('Create alert')
            ->assertSee('The AutoSwap mobile app')
            ->assertDontSee('data-test="recently-viewed"', false);
    }

    public function test_live_stats_use_real_counts(): void
    {
        $seller = User::factory()->create();
        Car::factory()->count(3)->for($seller, 'seller')->create(['state' => 'Lagos']);
        Car::factory()->swappable()->for($seller, 'seller')->create(['state' => 'Kano']);
        Car::factory()->status(CarStatus::Sold)->create(['state' => 'Oyo']); // not counted

        $response = $this->get('/')->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(['cars' => 4, 'swap' => 1, 'states' => 2, 'sellers' => 1], $stats);
    }

    public function test_cards_show_price_formatting_badges_and_hide_unlisted_cars(): void
    {
        $verified = User::factory()->create();
        $verified->forceFill(['verified_at' => now()])->save();

        Car::factory()->for($verified, 'seller')->featured()->create([
            'make' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'title' => null,
            'price' => 1_250_000_000, 'previous_price' => 1_500_000_000,
        ]);
        Car::factory()->status(CarStatus::Inactive)->create(['title' => 'Hidden Inactive Car']);
        Car::factory()->status(CarStatus::Sold)->create(['title' => 'Hidden Sold Car']);

        $this->get('/')
            ->assertOk()
            ->assertSee('2020 Toyota Camry')
            ->assertSee('₦12,500,000')
            ->assertSee('₦15,000,000')
            ->assertSee('Price drop 17%')
            ->assertSee('Verified seller')
            ->assertDontSee('Hidden Inactive Car')
            ->assertDontSee('Hidden Sold Car');
    }

    public function test_reserved_cars_show_with_a_badge(): void
    {
        Car::factory()->status(CarStatus::Reserved)->create(['title' => 'Reserved Lexus']);

        $this->get('/')->assertOk()->assertSee('Reserved Lexus')->assertSee('Reserved');
    }

    public function test_home_page_works_with_an_empty_database(): void
    {
        $this->get('/')->assertOk()->assertSee('No cars are listed yet');
    }

    public function test_whatsapp_button_only_shows_when_configured(): void
    {
        config(['autoswap.whatsapp' => '']);
        $this->get('/')->assertDontSee('data-test="whatsapp-float"', false);

        config(['autoswap.whatsapp' => '08031234567']);
        $this->get('/')->assertSee('data-test="whatsapp-float"', false)->assertSee('https://wa.me/2348031234567', false);
    }

    public function test_guest_sees_login_and_register_and_user_sees_dashboard(): void
    {
        $this->get('/')->assertSee(route('login'))->assertSee(route('register'));

        $this->actingAs(User::factory()->create())
            ->get('/')->assertSee(route('dashboard'))->assertDontSee('>Log in<', false);
    }
}
