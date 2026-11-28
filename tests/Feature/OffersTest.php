<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Offer;
use App\Models\User;
use App\Enums\CarStatus;
use App\Livewire\My\Offers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OffersTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guest_cannot_create_offer(): void
    {
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 15_000_000_00,
        ])->assertUnauthorized();
    }

    /** @test */
    public function authenticated_user_can_create_purchase_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 15_000_000_00,
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'message' => 'Interested in buying this car',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Offer sent!',
            ]);

        $this->assertDatabaseHas('offers', [
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function cannot_create_offer_on_own_car(): void
    {
        $user = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($user, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 15_000_000_00,
        ])->assertForbidden();
    }

    /** @test */
    public function cannot_create_offer_on_inactive_car(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Inactive,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 15_000_000_00,
        ])->assertForbidden();
    }

    /** @test */
    public function purchase_offer_amount_must_be_at_least_10000_kobo(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 5000, // Less than ₦10,000
        ])->assertUnprocessable();
    }

    /** @test */
    public function purchase_offer_cannot_exceed_double_asking_price(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00, // ₦1M
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'purchase',
            'amount' => 25_000_000_00, // More than 2x asking price
        ])->assertUnprocessable();
    }

    /** @test */
    public function authenticated_user_can_create_swap_offer(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 15_000_000_00,
            'open_to_swap' => true,
        ]);

        $buyersCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00, // Top-up amount
            'topup_direction' => 'buyer_pays',
            'offered_car_id' => $buyersCar->id,
            'message' => 'Willing to swap my car plus cash',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Swap proposal sent!',
            ]);

        $this->assertDatabaseHas('offers', [
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'offered_car_id' => $buyersCar->id,
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function swap_offer_requires_car_open_to_swap(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => false, // Not open to swap
        ]);

        $buyersCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'offered_car_id' => $buyersCar->id,
        ])->assertForbidden();
    }

    /** @test */
    public function swap_offer_requires_offered_car_id(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            // Missing offered_car_id
        ])->assertUnprocessable();
    }

    /** @test */
    public function swap_offer_offered_car_must_belong_to_buyer(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $otherUser = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $otherUsersCar = Car::factory()->for($otherUser, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'offered_car_id' => $otherUsersCar->id,
        ])->assertForbidden();
    }

    /** @test */
    public function swap_offer_offered_car_must_be_active(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $buyersInactiveCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Inactive,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'offered_car_id' => $buyersInactiveCar->id,
        ])->assertForbidden();
    }

    /** @test */
    public function cannot_swap_car_for_itself(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'offered_car_id' => $car->id,
        ])->assertForbidden();
    }

    /** @test */
    public function swap_offer_requires_topup_direction(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $buyersCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.offers.store', $car), [
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'offered_car_id' => $buyersCar->id,
            // Missing topup_direction
        ])->assertUnprocessable();
    }

    /** @test */
    public function seller_can_accept_purchase_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 15_000_000_00,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $response = $this->putJson(route('offers.update', $offer), [
            'action' => 'accept',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Offer accepted!',
            ]);

        $offer->refresh();
        $this->assertEquals('accepted', $offer->status);
        $this->assertNotNull($offer->responded_at);

        // Car should be reserved
        $car->refresh();
        $this->assertEquals(CarStatus::Reserved, $car->status);
    }

    /** @test */
    public function seller_can_reject_purchase_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $response = $this->putJson(route('offers.update', $offer), [
            'action' => 'reject',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Offer rejected.',
            ]);

        $offer->refresh();
        $this->assertEquals('rejected', $offer->status);

        // Car should remain active
        $car->refresh();
        $this->assertEquals(CarStatus::Active, $car->status);
    }

    /** @test */
    public function seller_can_counter_purchase_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 10_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $response = $this->putJson(route('offers.update', $offer), [
            'action' => 'counter',
            'counter_amount' => 14_000_000_00,
            'counter_message' => 'I can do ₦14M',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Counter offer sent!',
            ]);

        $offer->refresh();
        $this->assertEquals('countered', $offer->status);
        $this->assertEquals(14_000_000_00, $offer->counter_amount);
        $this->assertEquals('I can do ₦14M', $offer->counter_message);
    }

    /** @test */
    public function counter_offer_requires_counter_amount(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 10_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $this->putJson(route('offers.update', $offer), [
            'action' => 'counter',
            // Missing counter_amount
        ])->assertUnprocessable();
    }

    /** @test */
    public function buyer_can_accept_counter_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 10_000_000_00,
            'status' => 'countered',
            'counter_amount' => 14_000_000_00,
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('offers.accept-counter', $offer), []);

        $response->assertOk();

        $offer->refresh();
        $this->assertEquals('accepted', $offer->status);

        $car->refresh();
        $this->assertEquals(CarStatus::Reserved, $car->status);
    }

    /** @test */
    public function buyer_can_reject_counter_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 10_000_000_00,
            'status' => 'countered',
            'counter_amount' => 14_000_000_00,
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('offers.reject-counter', $offer), []);

        $response->assertOk();

        $offer->refresh();
        $this->assertEquals('rejected', $offer->status);

        $car->refresh();
        $this->assertEquals(CarStatus::Active, $car->status);
    }

    /** @test */
    public function buyer_can_withdraw_pending_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($buyer);

        $response = $this->deleteJson(route('offers.destroy', $offer));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Offer withdrawn.',
            ]);

        $offer->refresh();
        $this->assertEquals('withdrawn', $offer->status);
    }

    /** @test */
    public function only_buyer_can_withdraw_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $this->deleteJson(route('offers.destroy', $offer))->assertForbidden();
    }

    /** @test */
    public function cannot_withdraw_non_pending_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'accepted',
        ]);

        $this->actingAs($buyer);

        $this->deleteJson(route('offers.destroy', $offer))->assertForbidden();
    }

    /** @test */
    public function only_seller_can_respond_to_offer(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($otherBuyer);

        $this->putJson(route('offers.update', $offer), [
            'action' => 'accept',
        ])->assertForbidden();
    }

    /** @test */
    public function cannot_respond_to_non_pending_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'accepted',
        ]);

        $this->actingAs($seller);

        $this->putJson(route('offers.update', $offer), [
            'action' => 'reject',
        ])->assertForbidden();
    }

    /** @test */
    public function swap_accept_reserves_both_cars(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
        ]);

        $buyersCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'offered_car_id' => $buyersCar->id,
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'status' => 'pending',
        ]);

        $this->actingAs($seller);

        $this->putJson(route('offers.update', $offer), [
            'action' => 'accept',
        ])->assertOk();

        $car->refresh();
        $buyersCar->refresh();

        $this->assertEquals(CarStatus::Reserved, $car->status);
        $this->assertEquals(CarStatus::Reserved, $buyersCar->status);
    }

    /** @test */
    public function my_offers_page_shows_filtered_offers(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        Offer::factory()->count(3)->create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'status' => 'pending',
        ]);

        Offer::factory()->create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'status' => 'accepted',
        ]);

        Offer::factory()->create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'status' => 'rejected',
        ]);

        $this->actingAs($buyer);

        // Test the Livewire component directly
        Livewire::test(Offers::class)
            ->set('filter', 'pending')
            ->assertSee('Pending'); // Check the filter is applied (status badge shows capitalized)
    }

    /** @test */
    public function my_offers_page_shows_swap_details(): void
    {
        $buyer = User::factory()->create(['verified_at' => now()]);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'open_to_swap' => true,
            'title' => 'Toyota Camry',
            'price' => 15_000_000_00,
        ]);

        $buyersCar = Car::factory()->for($buyer, 'seller')->create([
            'status' => CarStatus::Active,
            'title' => 'Honda Accord',
            'price' => 10_000_000_00,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'offered_car_id' => $buyersCar->id,
            'type' => 'swap',
            'amount' => 5_000_000_00,
            'topup_direction' => 'buyer_pays',
            'status' => 'pending',
        ]);

        $this->actingAs($buyer);

        // Test the Livewire component directly
        Livewire::test(Offers::class)
            ->assertSee('Toyota Camry')
            ->assertSee('Honda Accord')
            ->assertSee('Swap proposal')
            ->assertSee('Buyer pays top-up');
    }
}