<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\User;
use App\Enums\CarStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guest_cannot_initialize_payment(): void
    {
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->post(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ])->assertRedirect('/login');
    }

    /** @test */
    public function authenticated_user_can_initialize_deposit_payment(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00, // ₦100,000
        ]);

        $this->actingAs($buyer);

        // Reset config to default
        config(['autoswap.deposit_percent' => 20]);

        // Mock Paystack service
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('initializeTransaction')
                ->once()
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test_ref',
                        'access_code' => 'test_access_code',
                        'reference' => 'test_ref_123',
                    ],
                    'message' => 'Authorization URL created',
                ]);
            $mock->shouldReceive('generateReference')
                ->once()
                ->andReturn('test_ref_123');
        });

        $response = $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'authorization_url',
                'reference',
                'payment_id',
            ]);

        $this->assertTrue($response->json('success'));

        // Payment record should be created
        $payment = Payment::where('user_id', $buyer->id)
            ->where('car_id', $car->id)
            ->where('type', 'deposit')
            ->first();

        $this->assertNotNull($payment);
        $this->assertEquals('initialized', $payment->status);
        $this->assertEquals(2_000_000_00, $payment->amount); // 20% deposit = ₦20,000
        $this->assertNotNull($payment->paystack_reference);
    }

    /** @test */
    public function authenticated_user_can_initialize_full_payment(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00, // ₦100,000
        ]);

        $this->actingAs($buyer);

        // Mock Paystack service
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('initializeTransaction')
                ->once()
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test_ref',
                        'access_code' => 'test_access_code',
                        'reference' => 'test_ref_456',
                    ],
                    'message' => 'Authorization URL created',
                ]);
            $mock->shouldReceive('generateReference')
                ->once()
                ->andReturn('test_ref_456');
        });

        $response = $this->postJson(route('cars.pay', $car), [
            'type' => 'full',
            'agree' => true,
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'authorization_url',
                'reference',
                'payment_id',
            ]);

        $payment = Payment::where('user_id', $buyer->id)
            ->where('car_id', $car->id)
            ->where('type', 'full')
            ->first();

        $this->assertNotNull($payment);
        $this->assertEquals(10_000_000_00, $payment->amount); // Full price
    }

    /** @test */
    public function cannot_pay_for_own_car(): void
    {
        $user = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($user, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ])->assertForbidden();
    }

    /** @test */
    public function cannot_pay_for_inactive_car(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Inactive,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ])->assertForbidden();
    }

    /** @test */
    public function payment_type_must_be_deposit_or_full(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'invalid',
            'agree' => true,
        ])->assertUnprocessable();
    }

    /** @test */
    public function payment_requires_agreement(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => false,
        ])->assertUnprocessable();
    }

    /** @test */
    public function payment_with_accepted_offer(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 9_500_000_00,
            'status' => 'accepted',
        ]);

        $this->actingAs($buyer);

        // Mock Paystack service
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('initializeTransaction')
                ->once()
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test_ref',
                        'access_code' => 'test_access_code',
                        'reference' => 'test_ref_789',
                    ],
                    'message' => 'Authorization URL created',
                ]);
            $mock->shouldReceive('generateReference')
                ->once()
                ->andReturn('test_ref_789');
        });

        $response = $this->postJson(route('cars.pay', $car), [
            'type' => 'full',
            'offer_id' => $offer->id,
            'agree' => true,
        ]);

        $response->assertOk();

        $payment = Payment::where('offer_id', $offer->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals($offer->id, $payment->offer_id);
    }

    /** @test */
    public function cannot_pay_with_offer_not_belonging_to_user(): void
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
            'amount' => 9_500_000_00,
            'status' => 'accepted',
        ]);

        $this->actingAs($otherBuyer);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'full',
            'offer_id' => $offer->id,
            'agree' => true,
        ])->assertNotFound(); // Offer not found for this user
    }

    /** @test */
    public function cannot_pay_with_offer_not_accepted(): void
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
            'amount' => 9_500_000_00,
            'status' => 'pending', // Not accepted
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.pay', $car), [
            'type' => 'full',
            'offer_id' => $offer->id,
            'agree' => true,
        ])->assertNotFound();
    }

    /** @test */
    public function minimum_payment_amount_check(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        // Very cheap car - deposit would be less than ₦100
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 1000, // ₦10 - deposit would be ₦2
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Payment amount is too small.',
            ]);
    }

    /** @test */
    public function payment_callback_verifies_transaction(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'deposit',
            'amount' => 2_000_000_00,
            'paystack_reference' => 'test_ref_123',
            'status' => 'initialized',
        ]);

        // Mock the Paystack service to return success
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyTransaction')
                ->with('test_ref_123')
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'reference' => 'test_ref_123',
                        'amount' => 2_000_000_00,
                    ],
                ]);
        });

        $response = $this->get(route('payment.callback', ['reference' => 'test_ref_123']));

        $response->assertOk();
        $response->assertSee('Deposit paid successfully');

        $payment->refresh();
        $this->assertEquals('success', $payment->status);
        $this->assertNotNull($payment->paid_at);

        // Car should be reserved for deposit
        $car->refresh();
        $this->assertEquals(CarStatus::Reserved, $car->status);
    }

    /** @test */
    public function payment_callback_full_payment_marks_car_sold(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'full',
            'amount' => 10_000_000_00,
            'paystack_reference' => 'test_ref_456',
            'status' => 'initialized',
        ]);

        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyTransaction')
                ->with('test_ref_456')
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'reference' => 'test_ref_456',
                        'amount' => 10_000_000_00,
                    ],
                ]);
        });

        $response = $this->get(route('payment.callback', ['reference' => 'test_ref_456']));

        $response->assertOk();
        $response->assertSee('Payment completed');

        $payment->refresh();
        $this->assertEquals('success', $payment->status);

        $car->refresh();
        $this->assertEquals(CarStatus::Sold, $car->status);
    }

    /** @test */
    public function payment_callback_failed_transaction(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'deposit',
            'amount' => 2_000_000_00,
            'paystack_reference' => 'test_ref_789',
            'status' => 'initialized',
        ]);

        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyTransaction')
                ->with('test_ref_789')
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'status' => 'failed',
                        'reference' => 'test_ref_789',
                    ],
                ]);
        });

        $response = $this->get(route('payment.callback', ['reference' => 'test_ref_789']));

        $response->assertOk();
        $response->assertSee('Payment failed');

        $payment->refresh();
        $this->assertEquals('failed', $payment->status);

        // Car should remain active
        $car->refresh();
        $this->assertEquals(CarStatus::Active, $car->status);
    }

    /** @test */
    public function payment_callback_abandoned_transaction(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'deposit',
            'amount' => 2_000_000_00,
            'paystack_reference' => 'test_ref_abandoned',
            'status' => 'initialized',
        ]);

        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyTransaction')
                ->with('test_ref_abandoned')
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'status' => 'abandoned',
                        'reference' => 'test_ref_abandoned',
                    ],
                ]);
        });

        $response = $this->get(route('payment.callback', ['reference' => 'test_ref_abandoned']));

        $response->assertOk();
        $response->assertSee('Payment was not completed');

        $payment->refresh();
        $this->assertEquals('abandoned', $payment->status);
    }

    /** @test */
    public function payment_callback_invalid_reference(): void
    {
        $response = $this->get(route('payment.callback', ['reference' => 'invalid_ref']));

        $response->assertOk();
        $response->assertSee('Payment record not found');
    }

    /** @test */
    public function payment_callback_missing_reference(): void
    {
        $response = $this->get(route('payment.callback'));

        $response->assertOk();
        $response->assertSee('Invalid payment reference');
    }

    /** @test */
    public function payment_webhook_verifies_signature(): void
    {
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyWebhookSignature')
                ->andReturn(false); // Invalid signature
        });

        $response = $this->postJson(route('payment.webhook'), [
            'event' => 'charge.success',
            'data' => ['reference' => 'test_ref'],
        ]);

        $response->assertStatus(400)
            ->assertJson(['message' => 'Invalid signature']);
    }

    /** @test */
    public function payment_webhook_processes_charge_success(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'full',
            'amount' => 10_000_000_00,
            'paystack_reference' => 'webhook_ref_123',
            'status' => 'initialized',
        ]);

        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyWebhookSignature')
                ->andReturn(true);
        });

        $response = $this->withHeaders([
            'x-paystack-signature' => 'valid_signature',
        ])->postJson(route('payment.webhook'), [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'webhook_ref_123',
                'status' => 'success',
            ],
        ]);

        $response->assertOk()
            ->assertJson(['message' => 'Webhook processed']);

        $payment->refresh();
        $this->assertEquals('success', $payment->status);
        $this->assertNotNull($payment->paid_at);

        $car->refresh();
        $this->assertEquals(CarStatus::Sold, $car->status);
    }

    /** @test */
    public function payment_webhook_processes_charge_failed(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'car_id' => $car->id,
            'type' => 'deposit',
            'amount' => 2_000_000_00,
            'paystack_reference' => 'webhook_ref_456',
            'status' => 'initialized',
        ]);

        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyWebhookSignature')
                ->andReturn(true);
        });

        $response = $this->withHeaders([
            'x-paystack-signature' => 'valid_signature',
        ])->postJson(route('payment.webhook'), [
            'event' => 'charge.failed',
            'data' => [
                'reference' => 'webhook_ref_456',
                'status' => 'failed',
            ],
        ]);

        $response->assertOk();

        $payment->refresh();
        $this->assertEquals('failed', $payment->status);
    }

    /** @test */
    public function payment_webhook_ignores_other_events(): void
    {
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyWebhookSignature')
                ->andReturn(true);
        });

        $response = $this->withHeaders([
            'x-paystack-signature' => 'valid_signature',
        ])->postJson(route('payment.webhook'), [
            'event' => 'transfer.success',
            'data' => ['reference' => 'some_ref'],
        ]);

        $response->assertOk()
            ->assertJson(['message' => 'Event ignored']);
    }

    /** @test */
    public function payment_webhook_payment_not_found(): void
    {
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('verifyWebhookSignature')
                ->andReturn(true);
        });

        $response = $this->withHeaders([
            'x-paystack-signature' => 'valid_signature',
        ])->postJson(route('payment.webhook'), [
            'event' => 'charge.success',
            'data' => ['reference' => 'nonexistent_ref'],
        ]);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Payment not found']);
    }

    /** @test */
    public function deposit_percent_config_used(): void
    {
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'price' => 10_000_000_00, // ₦100,000
        ]);

        config(['autoswap.deposit_percent' => 10]); // 10% instead of default 20%

        $this->actingAs($buyer);

        // Mock Paystack service
        $this->mock(\App\Services\Paystack::class, function ($mock) {
            $mock->shouldReceive('initializeTransaction')
                ->once()
                ->andReturn([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test_ref',
                        'access_code' => 'test_access_code',
                        'reference' => 'test_ref_config',
                    ],
                    'message' => 'Authorization URL created',
                ]);
            $mock->shouldReceive('generateReference')
                ->once()
                ->andReturn('test_ref_config');
        });

        $this->postJson(route('cars.pay', $car), [
            'type' => 'deposit',
            'agree' => true,
        ])->assertOk();

        $payment = Payment::where('user_id', $buyer->id)->first();
        $this->assertEquals(1_000_000_00, $payment->amount); // 10% = ₦10,000
    }
}