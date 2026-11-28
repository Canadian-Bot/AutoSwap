<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminSellersTest extends TestCase
{
    use RefreshDatabase;

    private function application(?User $user = null): SellerApplication
    {
        $user ??= User::factory()->create(['name' => 'Ada Applicant']);
        $app = new SellerApplication(['phone' => '08031234567', 'whatsapp' => '08031234567', 'seller_type' => 'dealer', 'business_name' => 'Ada Motors', 'state' => 'Lagos', 'city' => 'Ikeja', 'about' => 'Ten years in Berger.']);
        $app->user()->associate($user);
        $app->status = SellerApplication::PENDING;
        $app->save();

        return $app;
    }

    public function test_only_admins_can_open_or_use_the_page(): void
    {
        $app = $this->application();

        $this->get('/admin/sellers')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/sellers')->assertForbidden();

        $this->actingAs(User::factory()->create());
        Volt::test('admin.sellers')->assertForbidden();
        $this->assertNull($app->user->fresh()->verified_at);

        $this->actingAs(User::factory()->admin()->create());
        Volt::test('admin.sellers')
            ->assertOk()
            ->assertSee('Ada Applicant')->assertSee('Ada Motors')->assertSee('Ten years in Berger.')
            ->assertSee('data-test="account-age"', false);
    }

    public function test_admin_approves_an_application(): void
    {
        $admin = User::factory()->admin()->create();
        $app = $this->application();
        $this->actingAs($admin);

        Volt::test('admin.sellers')->call('approve', $app->id)->assertSee('is now a verified seller');

        $app->refresh();
        $this->assertSame('approved', $app->status);
        $this->assertSame($admin->id, $app->reviewed_by);
        $this->assertNotNull($app->reviewed_at);
        $this->assertNotNull($app->user->fresh()->verified_at);
        $this->assertTrue($app->user->fresh()->isVerifiedSeller());

        $note = $app->user->notifications()->sole();
        $this->assertSame('seller_approved', $note->data['kind']);

        // The new seller can now list.
        $this->actingAs($app->user)->get('/sell')->assertRedirect(route('sell.create'));
    }

    public function test_admin_rejects_with_a_required_note(): void
    {
        $admin = User::factory()->admin()->create();
        $app = $this->application();
        $this->actingAs($admin);

        Volt::test('admin.sellers')
            ->call('startReject', $app->id)
            ->call('reject')
            ->assertHasErrors(['note' => 'required'])
            ->set('note', 'Phone number did not answer.')
            ->call('reject')
            ->assertHasNoErrors();

        $app->refresh();
        $this->assertSame('rejected', $app->status);
        $this->assertSame('Phone number did not answer.', $app->admin_note);
        $this->assertNull($app->user->fresh()->verified_at);
        $this->assertSame('seller_rejected', $app->user->notifications()->sole()->data['kind']);

        $this->actingAs($app->user)->get('/sell')->assertSee('Phone number did not answer.');
    }

    public function test_admin_can_revoke_verification(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $seller = User::factory()->create(['name' => 'Revoke Me']);
        $seller->forceFill(['verified_at' => now()])->save();

        Volt::test('admin.sellers')->assertSee('Revoke Me')->call('revoke', $seller->id);

        $this->assertNull($seller->fresh()->verified_at);
        $this->actingAs($seller->fresh())->get('/sell/new')->assertRedirect(route('sell.start'));
    }

    public function test_revoking_takes_down_the_sellers_cars_and_blocks_edits_and_approval(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $seller->forceFill(['verified_at' => now()])->save();
        $cars = collect([CarStatus::Active, CarStatus::Reserved, CarStatus::Pending])
            ->map(fn ($s) => Car::factory()->create(['user_id' => $seller->id, 'status' => $s]));
        $sold = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Sold]);
        $draft = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Inactive]);

        $this->actingAs($admin);
        Volt::test('admin.sellers')->call('revoke', $seller->id)->assertSee('3 listings taken down');

        foreach ($cars as $car) {
            $car->refresh();
            $this->assertSame(CarStatus::Rejected, $car->status);
            $this->assertSame('Seller verification was revoked. Contact support.', $car->rejection_reason);
        }
        $this->assertSame(CarStatus::Sold, $sold->fresh()->status);
        $this->assertSame(CarStatus::Inactive, $draft->fresh()->status);
        $this->assertSame(0, $seller->cars()->publiclyVisible()->count(), 'nothing of theirs is public');
        $this->assertSame('seller_revoked', $seller->notifications()->sole()->data['kind']);

        // Public: gone.
        auth()->logout();
        $this->get(route('cars.show', $cars[0]))->assertNotFound();

        // Owner: can no longer edit.
        $this->actingAs($seller->fresh())->get(route('sell.edit', $cars[0]))->assertForbidden();

        // Admin: approving one of their cars is refused while they're unverified.
        $this->actingAs($admin);
        Volt::test('admin.listings')->set('filter', 'rejected')->call('approve', $cars[0]->id)
            ->assertSee('the seller is not verified');
        $this->assertSame(CarStatus::Rejected, $cars[0]->fresh()->status);
    }

    public function test_sidebar_shows_admin_links_with_pending_counts(): void
    {
        $this->application();

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertSee('Sell a car')->assertSee('My listings')
            ->assertDontSee('data-test="nav-admin-sellers"', false)
            ->assertDontSee('Repository');

        $admin = User::factory()->admin()->create();
        // Chain actingAs and get like the passing test does
        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#data-test="nav-admin-sellers".*?>\s*1\s*<#s', $html);
        $this->assertStringContainsString('data-test="nav-admin-listings"', $html);
    }
}
