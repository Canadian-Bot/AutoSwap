<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use App\Services\Paystack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regression tests for the featured-boost checkout and the shared payment webhook. */
class FeaturedPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function sellerCar(): Car
    {
        $seller = User::factory()->create();
        $seller->forceFill(['verified_at' => now()])->save();

        return Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Active]);
    }

    public function test_featured_checkout_creates_a_featured_payment(): void
    {
        config(['autoswap.featured_price' => 50000]);
        $car = $this->sellerCar();
        $this->mock(Paystack::class, function ($m) {
            $m->shouldReceive('generateReference')->andReturn('FEAT-OK');
            $m->shouldReceive('initializeTransaction')->andReturn([
                'status' => true, 'message' => 'ok', 'data' => ['authorization_url' => 'https://checkout.paystack.com/x', 'access_code' => 'ac'],
            ]);
        });

        // Used to fail with a database CHECK constraint error: payments.type didn't allow "featured".
        $this->actingAs($car->seller)->postJson(route('cars.feature', $car), ['agree' => true])
            ->assertOk()->assertJson(['success' => true]);

        $payment = Payment::sole();
        $this->assertSame('featured', $payment->type);
        $this->assertSame(5_000_000, $payment->amount);
    }

    public function test_car_purchase_endpoint_rejects_featured_type(): void
    {
        $car = $this->sellerCar();

        $this->actingAs(User::factory()->create())->postJson(route('cars.pay', $car), ['type' => 'featured', 'agree' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_featured_charge_on_the_main_webhook_features_the_car_instead_of_selling_it(): void
    {
        $car = $this->sellerCar();
        Payment::create(['user_id' => $car->user_id, 'car_id' => $car->id, 'type' => 'featured', 'amount' => 5_000_000,
            'paystack_reference' => 'FEAT-HOOK', 'status' => 'initialized']);
        $this->mock(Paystack::class, fn ($m) => $m->shouldReceive('verifyWebhookSignature')->andReturn(true));

        $this->postJson(route('payment.webhook'), ['event' => 'charge.success', 'data' => ['reference' => 'FEAT-HOOK', 'amount' => 5_000_000]],
            ['x-paystack-signature' => 'sig'])->assertOk();

        $car->refresh();
        $this->assertSame(CarStatus::Active, $car->status, 'a boost must never mark the car sold');
        $this->assertTrue($car->isFeaturePending(), 'paid boosts wait for admin approval');
        $this->assertFalse($car->isCurrentlyFeatured());
        $this->assertNotNull($car->featured_paid_at);
    }

    public function test_late_failure_webhook_does_not_undo_a_success(): void
    {
        $car = $this->sellerCar();
        $payment = Payment::create(['user_id' => User::factory()->create()->id, 'car_id' => $car->id, 'type' => 'deposit', 'amount' => 100_00,
            'paystack_reference' => 'DEP-DONE', 'status' => 'success', 'paid_at' => now()]);
        $this->mock(Paystack::class, fn ($m) => $m->shouldReceive('verifyWebhookSignature')->andReturn(true));

        $this->postJson(route('payment.webhook'), ['event' => 'charge.failed', 'data' => ['reference' => 'DEP-DONE']],
            ['x-paystack-signature' => 'sig'])->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
    }
}
