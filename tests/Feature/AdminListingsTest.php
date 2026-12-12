<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Livewire\CarBrowse;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminListingsTest extends TestCase
{
    use RefreshDatabase;

    private function car(CarStatus $status, array $attrs = []): Car
    {
        $seller = User::factory()->create(['name' => 'Seller '.$status->value]);
        $seller->forceFill(['verified_at' => now()])->save();

        return Car::factory()->create(array_merge([
            'user_id' => $seller->id, 'status' => $status, 'submitted_at' => now(),
            'make' => 'Zotye', 'model' => ucfirst($status->value).'mobile', 'title' => null, 'featured' => true,
        ], $attrs));
    }

    public function test_pending_rejected_and_draft_cars_never_show_publicly(): void
    {
        $pending = $this->car(CarStatus::Pending);
        $rejected = $this->car(CarStatus::Rejected);
        $draft = $this->car(CarStatus::Inactive);
        $live = $this->car(CarStatus::Active);

        // Browse, home and search suggestions
        Livewire::test(CarBrowse::class)
            ->assertSee($live->title)
            ->assertDontSee($pending->title)->assertDontSee($rejected->title)->assertDontSee($draft->title);

        $this->get('/')->assertOk()->assertSee($live->title)
            ->assertDontSee($pending->title)->assertDontSee($rejected->title)->assertDontSee($draft->title);

        $models = collect($this->getJson('/api/suggest?q=zotye')->json('data'))->pluck('model');
        $this->assertSame(['Activemobile'], $models->all());

        // Detail pages: 404 for guests and other users; owner and admins can open them, with a status banner.
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();
        foreach ([$pending, $rejected, $draft] as $car) {
            $this->get(route('cars.show', $car))->assertNotFound();
            $this->actingAs($stranger)->get(route('cars.show', $car))->assertNotFound();
            $this->actingAs($car->seller)->get(route('cars.show', $car))->assertOk()->assertSee('data-test="status-banner"', false);
            $this->actingAs($admin)->get(route('cars.show', $car))->assertOk()
                ->assertSee('not visible to buyers')->assertSee('data-test="admin-review-link"', false);
            auth()->logout();
        }

        $this->assertSame($pending->views, $pending->fresh()->views, 'previews do not count as views');
    }

    public function test_only_admins_can_open_or_use_the_review_page(): void
    {
        $car = $this->car(CarStatus::Pending);

        $this->get('/admin/listings')->assertRedirect('/login');
        $this->actingAs($car->seller)->get('/admin/listings')->assertForbidden();

        $this->actingAs($car->seller);
        Volt::test('admin.listings')->assertForbidden();
        $this->assertSame(CarStatus::Pending, $car->fresh()->status);
    }

    public function test_admin_sees_the_pending_queue_and_approves(): void
    {
        $admin = User::factory()->admin()->create();
        $car = $this->car(CarStatus::Pending);
        $active = $this->car(CarStatus::Active);
        $this->actingAs($admin);

        $this->get('/admin/listings')->assertOk()
            ->assertSee($car->title)->assertDontSee($active->title)
            ->assertSee('Seller pending')->assertSee('Verified')
            ->assertSee(route('cars.show', $car), false);

        Volt::test('admin.listings')->call('approve', $car->id)->assertSee('is now live');

        $car->refresh();
        $this->assertSame(CarStatus::Active, $car->status);
        $this->assertSame($admin->id, $car->approved_by);
        $this->assertNotNull($car->approved_at);
        $this->assertSame('listing_approved', $car->seller->notifications()->sole()->data['kind']);

        auth()->logout();
        $this->get(route('cars.show', $car))->assertOk();
        Livewire::test(CarBrowse::class)->assertSee($car->title);

        // The seller sees the notification on the dashboard.
        $this->actingAs($car->seller)->get('/dashboard')->assertSee('Listing approved');
    }

    public function test_admin_rejects_with_a_reason_the_seller_sees(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $car = $this->car(CarStatus::Pending);

        Volt::test('admin.listings')
            ->call('startReject', $car->id)
            ->call('reject')
            ->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'The photos show a different car.')
            ->call('reject')
            ->assertHasNoErrors();

        $car->refresh();
        $this->assertSame(CarStatus::Rejected, $car->status);
        $this->assertSame('The photos show a different car.', $car->rejection_reason);
        $this->assertSame('listing_rejected', $car->seller->notifications()->sole()->data['kind']);

        $this->actingAs($car->seller);
        Volt::test('my.listings')->assertSee('The photos show a different car.');
        $this->actingAs($car->seller)->get(route('cars.show', $car))->assertOk()->assertSee('The photos show a different car.');

        auth()->logout();
        $this->get(route('cars.show', $car))->assertNotFound();
    }

    public function test_filters_and_sidebar_badge(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = $this->car(CarStatus::Pending);
        $rejected = $this->car(CarStatus::Rejected);

        // Test the dashboard sidebar badge first
        $this->actingAs($admin);
        $html = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#data-test="nav-admin-listings".*?>\s*1\s*<#s', $html);

        Volt::test('admin.listings')
            ->assertSee($pending->title)->assertDontSee($rejected->title)
            ->set('filter', 'rejected')
            ->assertSee($rejected->title)->assertDontSee($pending->title)
            ->set('filter', 'all')
            ->assertSee($rejected->title)->assertSee($pending->title);
    }

    public function test_owner_sees_an_edit_link_on_the_car_page(): void
    {
        $car = $this->car(CarStatus::Active);

        $this->actingAs($car->seller)->get(route('cars.show', $car))->assertOk()
            ->assertSee('data-test="edit-listing"', false)
            ->assertSee(route('sell.edit', $car), false);
    }

    public function test_sell_links_point_to_the_sell_flow(): void
    {
        $this->get('/')->assertOk()->assertSee(route('sell.start'), false)->assertSee('data-test="header-sell"', false);
    }
}
