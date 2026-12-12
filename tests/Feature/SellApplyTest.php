<?php

namespace Tests\Feature;

use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class SellApplyTest extends TestCase
{
    use RefreshDatabase;

    private function verified(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['verified_at' => now()])->save();

        return $user;
    }

    private function fillValid($component)
    {
        return $component
            ->set('phone', '0803 123 4567')
            ->set('seller_type', 'individual')
            ->set('state', 'Lagos')
            ->set('city', 'Ikeja')
            ->set('about', 'I sell my family cars.')
            ->set('agree', true);
    }

    public function test_guests_are_sent_to_login_and_back(): void
    {
        $this->get('/sell')->assertRedirect('/login');
        $this->assertSame(url('/sell'), session('url.intended'));
        $this->get('/sell/new')->assertRedirect('/login');
        $this->get('/my/listings')->assertRedirect('/login');
    }

    public function test_unverified_user_gets_the_application_form_not_the_listing_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/sell/new')->assertRedirect(route('sell.start'));
        Volt::test('sell.apply', ['user' => $user])
            ->assertOk()
            ->assertSee('Become a verified seller')
            ->assertSee('data-test="apply-form"', false)
            ->assertDontSee('data-test="listing-form"', false);
    }

    public function test_verified_seller_goes_straight_to_the_listing_form(): void
    {
        $user = $this->verified();

        $this->actingAs($user);
        Volt::test('sell.apply')->assertRedirect(route('sell.create'));
        Volt::test('sell.listing-form')->assertOk()->assertSee('data-test="listing-form"', false);
    }

    public function test_user_can_apply_and_contact_numbers_are_saved(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->fillValid(Volt::test('sell.apply'))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Under review');

        $app = SellerApplication::sole();
        $this->assertSame($user->id, $app->user_id);
        $this->assertSame('pending', $app->status);
        $this->assertSame('08031234567', $app->phone);
        $this->assertSame('08031234567', $app->whatsapp, '"same as phone" copies the number');
        $this->assertSame('08031234567', $user->fresh()->phone);
        $this->assertSame('08031234567', $user->fresh()->whatsapp);
        $this->assertNull($user->fresh()->verified_at, 'applying does not verify');

        Volt::test('sell.apply', ['user' => $user])
            ->assertOk()
            ->assertSee('data-test="application-pending"', false)
            ->assertDontSee('data-test="apply-form"', false);
    }

    public function test_application_validation(): void
    {
        $this->actingAs(User::factory()->create());

        Volt::test('sell.apply')
            ->set('phone', '12345')
            ->set('whatsappSame', false)
            ->set('whatsapp', '+1 555 0100')
            ->set('seller_type', 'dealer')
            ->set('state', 'Atlantis')
            ->call('submit')
            ->assertHasErrors(['phone' => 'regex', 'whatsapp' => 'regex', 'business_name' => 'required_if', 'state', 'city', 'agree']);

        // +234 numbers are accepted
        $this->fillValid(Volt::test('sell.apply'))
            ->set('phone', '+234 803 123 4567')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('+2348031234567', SellerApplication::sole()->phone);
    }

    public function test_a_second_pending_application_is_blocked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->fillValid(Volt::test('sell.apply'))->call('submit')->assertHasNoErrors();

        // A stale form (opened before the first was sent) can't create a duplicate.
        $this->fillValid(Volt::test('sell.apply'))->call('submit')->assertHasErrors('phone');

        $this->assertSame(1, SellerApplication::count());
    }

    public function test_rejected_applicant_sees_the_note_and_can_apply_again(): void
    {
        $user = User::factory()->create();
        $old = new SellerApplication(['phone' => '08031234567', 'seller_type' => 'individual', 'state' => 'Lagos', 'city' => 'Yaba']);
        $old->user()->associate($user);
        $old->status = SellerApplication::REJECTED;
        $old->admin_note = 'We could not reach your phone.';
        $old->save();
        $this->travel(25)->hours(); // past the 24-hour re-apply cooldown

        $this->actingAs($user);
        Volt::test('sell.apply')
            ->assertOk()
            ->assertSee('We could not reach your phone.')
            ->assertSee('data-test="apply-form"', false);

        Volt::test('sell.apply')
            ->assertSet('city', 'Yaba')
            ->set('agree', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(2, $user->sellerApplications()->count());
        $this->assertSame('pending', $user->latestSellerApplication()->status);
    }

    public function test_rejected_applicant_waits_24_hours_before_reapplying(): void
    {
        $user = User::factory()->create();
        $old = new SellerApplication(['phone' => '08031234567', 'seller_type' => 'individual', 'state' => 'Lagos', 'city' => 'Yaba']);
        $old->user()->associate($user);
        $old->status = SellerApplication::REJECTED;
        $old->admin_note = 'Blurry ID.';
        $old->save();
        $this->actingAs($user);

        Volt::test('sell.apply', ['user' => $user])
            ->assertOk()
            ->assertSee('data-test="reapply-cooldown"', false)
            ->assertSee('You can apply again');

        $this->travel(2)->hours();
        Volt::test('sell.apply')->set('agree', true)->call('submit')
            ->assertHasErrors('phone')
            ->assertSee('You can apply again');
        $this->assertSame(1, SellerApplication::count());

        $this->travel(23)->hours();
        Volt::test('sell.apply')->set('agree', true)->call('submit')->assertHasNoErrors();
        $this->assertSame(2, SellerApplication::count());
    }
}