<?php

namespace Tests\Feature;

use App\Livewire\CarAlertForm;
use App\Livewire\PriceGuide;
use App\Livewire\SwapValueChecker;
use App\Models\Car;
use App\Models\CarAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Livewire widgets on the home page: car alerts, price guide and swap value checker. */
class HomeWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alert_form_validates_input(): void
    {
        Livewire::test(CarAlertForm::class)
            ->set('email', 'not-an-email')
            ->set('state', 'Atlantis')
            ->set('max_price', 50)
            ->call('save')
            ->assertHasErrors(['email', 'state', 'max_price']);

        Livewire::test(CarAlertForm::class)
            ->set('email', '')
            ->call('save')
            ->assertHasErrors(['email' => 'required']);

        $this->assertSame(0, CarAlert::count());
    }

    public function test_alert_form_saves_request_with_price_in_kobo(): void
    {
        Livewire::test(CarAlertForm::class)
            ->set('email', 'Ada@Example.com')
            ->set('make', 'Toyota')
            ->set('model', 'Camry')
            ->set('max_price', 15_000_000)
            ->set('state', 'Lagos')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true)
            ->assertSee('Alert saved');

        $alert = CarAlert::sole();
        $this->assertSame('ada@example.com', $alert->email);
        $this->assertSame('Toyota', $alert->make);
        $this->assertSame(1_500_000_000, $alert->max_price);
        $this->assertSame('Lagos', $alert->state);
        $this->assertNull($alert->user_id);
    }

    public function test_alert_form_prefills_email_and_links_user_when_logged_in(): void
    {
        $user = User::factory()->create(['email' => 'buyer@example.com']);

        Livewire::actingAs($user)->test(CarAlertForm::class)
            ->assertSet('email', 'buyer@example.com')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($user->id, CarAlert::sole()->user_id);
    }

    public function test_price_guide_shows_range_or_not_enough_data(): void
    {
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2015, 'price' => 800_000_000]);
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2016, 'price' => 1_000_000_000]);

        Livewire::test(PriceGuide::class)
            ->set('make', 'Toyota')->set('model', 'Corolla')->set('year', 2015)
            ->call('estimate')
            ->assertHasNoErrors()
            ->assertSee('Estimated range')
            ->assertSee('₦8,330,000') // 2015 ₦8M (weight 1) + 2016 ₦10M depreciated to ₦9M (weight ½)
            ->assertSee('This is an estimate');

        Livewire::test(PriceGuide::class)
            ->set('make', 'Tesla')->set('model', 'Model 3')->set('year', 2020)
            ->call('estimate')
            ->assertSee('Not enough data yet');

        Livewire::test(PriceGuide::class)->call('estimate')->assertHasErrors(['make', 'model', 'year']);
    }

    public function test_swap_checker_lists_matches_with_top_up_direction(): void
    {
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2015, 'price' => 900_000_000]);
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2016, 'price' => 1_100_000_000]);
        Car::factory()->swappable()->create(['make' => 'Honda', 'model' => 'Accord', 'title' => 'Pricier Swap Car', 'price' => 1_200_000_000]);
        Car::factory()->swappable()->create(['make' => 'Honda', 'model' => 'Accord', 'title' => 'Cheaper Swap Car', 'price' => 800_000_000]);
        Car::factory()->swappable()->create(['make' => 'Honda', 'model' => 'Accord', 'title' => 'Way Too Expensive', 'price' => 5_000_000_000]);

        Livewire::test(SwapValueChecker::class)
            ->set('make', 'Toyota')->set('model', 'Corolla')->set('year', 2015)
            ->call('check')
            ->assertHasNoErrors()
            ->assertSee('₦9,300,000') // 2015 ₦9M (weight 1) + 2016 ₦11M depreciated to ₦9.9M (weight ½)
            ->assertSee('Pricier Swap Car')
            ->assertSee('You add')
            ->assertSee('₦2,700,000')
            ->assertSee('₦1,300,000')
            ->assertSee('Cheaper Swap Car')
            ->assertSee('Seller adds')
            ->assertDontSee('Way Too Expensive');
    }

    public function test_swap_checker_handles_not_enough_data(): void
    {
        Livewire::test(SwapValueChecker::class)
            ->set('make', 'Tesla')->set('model', 'Model S')->set('year', 2021)
            ->call('check')
            ->assertSee('Not enough data yet');
    }
}
