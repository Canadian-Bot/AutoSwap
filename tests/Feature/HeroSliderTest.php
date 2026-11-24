<?php

namespace Tests\Feature;

use App\Enums\HeroPage;
use App\Models\HeroSlide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroSliderTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_active_slides_in_order_and_keeps_the_search_form(): void
    {
        HeroSlide::factory()->create(['image_path' => 'hero/second.jpg', 'position' => 2, 'heading' => 'Second slide heading']);
        HeroSlide::factory()->create(['image_path' => 'hero/first.jpg', 'position' => 1]);
        HeroSlide::factory()->inactive()->create(['image_path' => 'hero/inactive.jpg', 'position' => 3]);
        HeroSlide::factory()->page(HeroPage::Cars)->create(['image_path' => 'hero/cars-only.jpg']);

        $response = $this->get('/')->assertOk();

        $response->assertSeeInOrder(['storage/hero/first.jpg', 'storage/hero/second.jpg'], false)
            ->assertDontSee('hero/inactive.jpg', false)
            ->assertDontSee('hero/cars-only.jpg', false)
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('Slide 1 of 2', false)
            ->assertSee('data-test="hero-controls"', false)
            ->assertSee('data-test="hero-pause"', false)
            ->assertSee('data-autoplay="true"', false)
            ->assertSee('data-interval="6"', false)
            // search form and stats still render on top of the slides
            ->assertSee('role="search"', false)
            ->assertSee('name="max_price"', false)
            ->assertSee('data-test="live-stats"', false)
            // the slide heading is offered, and the default headline stays for slides without text
            ->assertSee('Second slide heading')
            ->assertSee('Buy it. Sell it.');

        $this->assertSame(2, substr_count($response->getContent(), 'data-test="hero-slide"'));
        // first image eager; the rest are deferred (data-src, loaded after page load or when shown)
        $this->assertMatchesRegularExpression('#<img src="[^"]*hero/first\.jpg" alt="" class="size-full object-cover" loading="eager"#', $response->getContent());
        $this->assertMatchesRegularExpression('#<img data-src="[^"]*hero/second\.jpg"#', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('#<img src="[^"]*hero/second\.jpg" alt="" class="size-full object-cover" decoding#', $response->getContent());
    }

    public function test_autoplay_interval_comes_from_config_and_is_clamped(): void
    {
        HeroSlide::factory()->count(2)->create();

        config(['autoswap.hero_interval' => 9]);
        $this->get('/')->assertSee('data-interval="9"', false)->assertSee('autoswapHeroSlider(2, 9000)', false);

        config(['autoswap.hero_interval' => 60]);
        $this->get('/')->assertSee('data-interval="15"', false);

        config(['autoswap.hero_interval' => 1]);
        $this->get('/')->assertSee('data-interval="3"', false);
    }

    public function test_home_falls_back_to_default_design_with_no_active_slides(): void
    {
        HeroSlide::factory()->inactive()->create(['image_path' => 'hero/off.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Buy it. Sell it.')
            ->assertSee('role="search"', false)
            ->assertDontSee('data-test="hero-slide"', false)
            ->assertDontSee('aria-roledescription="carousel"', false)
            ->assertDontSee('hero/off.jpg', false);
    }

    public function test_single_slide_has_no_controls(): void
    {
        HeroSlide::factory()->create(['image_path' => 'hero/only.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('hero/only.jpg', false)
            ->assertSee('data-autoplay="false"', false)
            ->assertDontSee('data-test="hero-controls"', false);
    }

    public function test_slide_button_renders(): void
    {
        HeroSlide::factory()->create(['heading' => 'Swap season', 'subheading' => 'Trade up today', 'button_label' => 'Start swapping', 'button_url' => '/#swap']);

        $this->get('/')->assertSee('Swap season')->assertSee('Trade up today')
            ->assertSee('data-test="hero-button"', false)->assertSee('Start swapping')->assertSee('href="/#swap"', false);
    }

    public function test_cars_and_guides_banners_use_slides_or_fallback_title(): void
    {
        // Fallback: styled title banner, no carousel
        $this->get('/cars')->assertOk()->assertSee('data-test="page-hero"', false)->assertSee('Browse cars')
            ->assertDontSee('data-test="hero-slide"', false);
        $this->get('/guides')->assertOk()->assertSee('data-test="page-hero"', false)->assertSee('Buy smarter, sell faster')
            ->assertDontSee('data-test="hero-slide"', false);

        HeroSlide::factory()->page(HeroPage::Cars)->create(['image_path' => 'hero/cars.jpg', 'heading' => 'Find your next ride']);
        HeroSlide::factory()->page(HeroPage::Guides)->create(['image_path' => 'hero/guides.jpg']);

        $this->get('/cars')->assertOk()->assertSee('hero/cars.jpg', false)->assertSee('Find your next ride')
            ->assertDontSee('hero/guides.jpg', false);
        $this->get('/guides')->assertOk()->assertSee('hero/guides.jpg', false)->assertSee('Buy smarter, sell faster')
            ->assertDontSee('hero/cars.jpg', false);
    }
}
