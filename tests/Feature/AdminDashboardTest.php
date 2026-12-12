<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\AdCampaign;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use App\Support\AdminMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(array $attrs = []): AdCampaign
    {
        $c = new AdCampaign(array_merge([
            'user_id' => User::factory()->create()->id, 'title' => 'Tokunbo deals', 'placement' => AdCampaign::PLACEMENT_BROWSE_TOP,
            'budget' => 20000, 'starts_at' => now(), 'ends_at' => now()->addDays(7),
        ], $attrs));
        $c->status = $attrs['status'] ?? AdCampaign::STATUS_PENDING;
        $c->save();

        return $c;
    }

    public function test_only_admins_can_open_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $this->actingAs(User::factory()->create());
        Volt::test('admin.dashboard')->assertForbidden();
    }

    public function test_daily_series_counts_real_rows_by_day(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        User::factory()->count(2)->create();
        User::factory()->create()->forceFill(['created_at' => now()->subDays(3)])->save();
        User::factory()->create()->forceFill(['created_at' => now()->subDays(40)])->save(); // outside 30 days

        $series = AdminMetrics::users(30);

        $this->assertCount(30, $series);
        $this->assertSame(2, $series[now()->toDateString()]);
        $this->assertSame(1, $series[now()->subDays(3)->toDateString()]);
        $this->assertSame(3, array_sum($series));
        $this->assertSame(now()->toDateString(), array_key_last($series));
    }

    public function test_revenue_adds_payments_featured_boosts_and_paid_ads(): void
    {
        $car = Car::factory()->create(['featured_paid_at' => now()]); // counted once, via its payment row below
        Payment::create(['user_id' => $car->user_id, 'car_id' => $car->id, 'type' => 'deposit', 'amount' => 25_000_000,
            'paystack_reference' => 'ref-ok', 'status' => 'success', 'paid_at' => now()]);
        Payment::create(['user_id' => $car->user_id, 'car_id' => $car->id, 'type' => 'featured', 'amount' => 5_000_000,
            'paystack_reference' => 'ref-feat', 'status' => 'success', 'paid_at' => now()]);
        Payment::create(['user_id' => $car->user_id, 'car_id' => $car->id, 'type' => 'deposit', 'amount' => 99_000_000,
            'paystack_reference' => 'ref-failed', 'status' => 'failed']);
        $this->campaign(['paid_at' => now()]);
        $this->campaign(); // unpaid: not revenue

        $revenue = AdminMetrics::revenue(7);

        $this->assertEquals(250_000, array_sum($revenue['payments']));
        $this->assertEquals(50_000, array_sum($revenue['featured']));
        $this->assertEquals(20_000, array_sum($revenue['ads']));
        $this->assertEquals(320_000, array_sum($revenue['total']));
    }

    public function test_health_checks_are_real(): void
    {
        $health = AdminMetrics::health();

        $this->assertSame(['database', 'queue', 'cache', 'storage'], array_keys($health));
        $this->assertSame('healthy', $health['database']['status']);
        $this->assertStringContainsString('Sqlite', $health['database']['detail']);
        $this->assertStringNotContainsString('Redis', $health['cache']['detail']);
    }

    public function test_dashboard_shows_real_numbers_and_period_switch(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Car::factory()->count(2)->create(['status' => CarStatus::Active]);
        Car::factory()->create(['status' => CarStatus::Pending]);
        $this->campaign();

        Volt::test('admin.dashboard')
            ->assertOk()
            ->assertSeeHtml('data-test="stat-active-listings">2<')
            ->assertSee('1 listings')
            ->assertSee('1 ads')
            ->assertSee('New listings (30 days)')
            ->assertDontSee('Hit ratio 94%')
            ->set('days', 7)
            ->assertSee('New listings (7 days)')
            ->set('days', 12345)
            ->assertSet('days', 30);
    }
}
