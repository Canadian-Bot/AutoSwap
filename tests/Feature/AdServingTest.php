<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\AdCampaign;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdServingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['autoswap.ads.cost_per_click' => 100]);
    }

    private function ad(string $placement, array $attrs = [], string $status = AdCampaign::STATUS_ACTIVE): AdCampaign
    {
        $c = new AdCampaign(array_merge([
            'user_id' => User::factory()->create()->id, 'title' => 'Sponsored '.$placement, 'description' => 'Best Tokunbo deals in Lagos',
            'target_url' => 'https://dealer.example.com/offer', 'placement' => $placement, 'budget' => 1000, 'daily_budget' => 0,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(7), 'paid_at' => now(),
        ], $attrs));
        $c->status = $status;
        $c->save();

        return $c;
    }

    public function test_running_ads_show_in_their_slots_and_others_do_not(): void
    {
        $this->ad(AdCampaign::PLACEMENT_HOME_HERO, ['title' => 'Home hero ad']);
        $this->ad(AdCampaign::PLACEMENT_BROWSE_TOP, ['title' => 'Browse top ad']);
        $this->ad(AdCampaign::PLACEMENT_BROWSE_TOP, ['title' => 'Pending ad'], AdCampaign::STATUS_PENDING);
        $this->ad(AdCampaign::PLACEMENT_BROWSE_TOP, ['title' => 'Expired ad', 'ends_at' => now()->subDay()]);
        Car::factory()->create(['status' => CarStatus::Active]);

        $this->get('/')->assertOk()->assertSee('Home hero ad')->assertSee('Sponsored')->assertDontSee('Browse top ad');
        $this->get('/cars')->assertOk()->assertSee('Browse top ad')->assertDontSee('Pending ad')->assertDontSee('Expired ad');
    }

    public function test_impressions_count_once_per_visitor_per_day(): void
    {
        $ad = $this->ad(AdCampaign::PLACEMENT_HOME_HERO);

        $this->get('/');
        $this->get('/');
        $this->assertSame(1, $ad->fresh()->impressions);
    }

    public function test_click_is_charged_once_and_redirects_to_the_advertiser(): void
    {
        $ad = $this->ad(AdCampaign::PLACEMENT_HOME_HERO);

        $this->get(route('ads.click', $ad))->assertRedirect('https://dealer.example.com/offer');
        $this->get(route('ads.click', $ad))->assertRedirect('https://dealer.example.com/offer');

        $ad->refresh();
        $this->assertSame(1, $ad->clicks);
        $this->assertEquals(100, (float) $ad->spent);
    }

    public function test_budget_is_never_overspent_and_spent_ads_stop_showing(): void
    {
        $ad = $this->ad(AdCampaign::PLACEMENT_HOME_HERO, ['budget' => 150, 'spent' => 100, 'title' => 'Nearly spent']);

        $this->get(route('ads.click', $ad));
        $this->assertEquals(150, (float) $ad->fresh()->spent, 'only the ₦50 left is charged');

        $this->get('/')->assertDontSee('Nearly spent');
    }

    public function test_unsafe_targets_and_stopped_ads_are_not_followed_or_charged(): void
    {
        $evil = $this->ad(AdCampaign::PLACEMENT_HOME_HERO, ['target_url' => 'javascript:alert(1)']);
        $this->get(route('ads.click', $evil))->assertRedirect(route('home'));

        $paused = $this->ad(AdCampaign::PLACEMENT_HOME_HERO, [], AdCampaign::STATUS_PAUSED);
        $this->get(route('ads.click', $paused))->assertRedirect('https://dealer.example.com/offer');
        $this->assertSame(0, $paused->fresh()->clicks);
        $this->assertEquals(0, (float) $paused->fresh()->spent);
    }

    public function test_car_page_ads_respect_targeting(): void
    {
        $this->ad(AdCampaign::PLACEMENT_CAR_DETAIL, ['title' => 'Toyota parts ad', 'targeting' => ['make' => 'toyota', 'max_price' => 30_000_000]]);
        $this->ad(AdCampaign::PLACEMENT_CAR_DETAIL, ['title' => 'Lexus only ad', 'targeting' => ['make' => 'Lexus']]);
        $camry = Car::factory()->create(['make' => 'Toyota', 'model' => 'Camry', 'price' => 18_000_000_00, 'status' => CarStatus::Active]);
        $pricey = Car::factory()->create(['make' => 'Toyota', 'model' => 'Land Cruiser', 'price' => 95_000_000_00, 'status' => CarStatus::Active]);

        $this->get(route('cars.show', $camry))->assertSee('Toyota parts ad')->assertDontSee('Lexus only ad');
        $this->get(route('cars.show', $pricey))->assertDontSee('Toyota parts ad')->assertDontSee('Lexus only ad');
    }
}
