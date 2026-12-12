<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Livewire\CarBrowse;
use App\Models\AdminActivity;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminFeaturedTest extends TestCase
{
    use RefreshDatabase;

    /** A verified seller's live car with a paid featured request waiting for review. */
    private function pendingRequest(string $title = 'Boosted Camry'): Car
    {
        $seller = User::factory()->create();
        $seller->forceFill(['verified_at' => now()])->save();
        $car = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Active, 'title' => $title]);
        $car->forceFill(['featured_status' => 'pending', 'featured_paid_at' => now()])->save();
        Payment::create(['user_id' => $seller->id, 'car_id' => $car->id, 'type' => 'featured', 'amount' => 5_000_000,
            'paystack_reference' => 'FEAT-'.$car->id, 'status' => 'success', 'paid_at' => now()]);

        return $car;
    }

    public function test_only_admins(): void
    {
        $this->get('/admin/featured')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/featured')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/featured')->assertOk();
    }

    public function test_pending_requests_are_not_featured_until_approved(): void
    {
        $car = $this->pendingRequest();
        $this->actingAs(User::factory()->admin()->create());

        $this->assertFalse($car->isCurrentlyFeatured());
        Volt::test('admin.featured')->assertSee('Boosted Camry')->assertSee('FEAT-'.$car->id)
            ->call('approve', $car->id)->assertSee('Featured: Boosted Camry');

        $car->refresh();
        $this->assertTrue($car->isCurrentlyFeatured());
        $this->assertSame('approved', $car->featured_status);
        $this->assertTrue($car->featured_until->between(now()->addDays(29), now()->addDays(31)));
        $this->assertSame('featured_approved', $car->seller->notifications()->sole()->data['kind']);
        $this->assertSame('featured.approved', AdminActivity::sole()->action);

        auth()->logout();
        // Featured cars come first on the default browse order.
        Car::factory()->create(['status' => CarStatus::Active, 'title' => 'Newer plain car']);
        $first = Livewire::test(CarBrowse::class)->viewData('cars')->first();
        $this->assertTrue($first->is($car));
    }

    public function test_decline_needs_a_reason_and_tells_the_admin_what_to_refund(): void
    {
        $car = $this->pendingRequest();
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.featured')
            ->call('startReject', $car->id)
            ->call('reject')->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'Cover photo is blurry.')
            ->call('reject')->assertHasNoErrors()
            ->assertSee('Refund ₦50,000 for FEAT-'.$car->id);

        $car->refresh();
        $this->assertSame('rejected', $car->featured_status);
        $this->assertFalse($car->isCurrentlyFeatured());
        $this->assertSame('featured_rejected', $car->seller->notifications()->sole()->data['kind']);
    }

    public function test_extend_and_end(): void
    {
        $car = $this->pendingRequest();
        $this->actingAs(User::factory()->admin()->create());
        $component = Volt::test('admin.featured')->call('approve', $car->id);
        $until = $car->fresh()->featured_until;

        $component->call('extend', $car->id, 7);
        $this->assertTrue($car->fresh()->featured_until->equalTo($until->copy()->addDays(7)));

        $component->call('end', $car->id);
        $this->assertFalse($car->fresh()->isCurrentlyFeatured());
    }

    public function test_seller_sees_pending_state_and_cannot_pay_twice(): void
    {
        $car = $this->pendingRequest();
        $this->actingAs($car->seller);

        Volt::test('my.listings')->assertSeeHtml('data-test="featured-pending-'.$car->id.'"')->assertDontSee('Make Featured');
        Volt::test('my.listings')->call('openFeaturedModal', $car->id)->assertForbidden();
        $this->postJson(route('cars.feature', $car), ['agree' => true])->assertForbidden();
    }

    public function test_non_admin_cannot_approve(): void
    {
        $car = $this->pendingRequest();
        $this->actingAs(User::factory()->create());

        Volt::test('admin.featured')->assertForbidden();
        $this->assertTrue($car->fresh()->isFeaturePending());
    }
}
