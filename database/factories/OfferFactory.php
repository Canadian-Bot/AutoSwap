<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OfferFactory extends Factory
{
    protected $model = Offer::class;

    public function definition(): array
    {
        return [
            'car_id' => Car::factory(),
            'buyer_id' => User::factory(),
            'offered_car_id' => null,
            'type' => fake()->randomElement(Offer::TYPES),
            'amount' => fake()->numberBetween(10_000_000, 50_000_000_00),
            'topup_direction' => fake()->randomElement(Offer::TOUP_DIRECTIONS),
            'message' => fake()->optional()->sentence(),
            'status' => 'pending',
            'counter_message' => null,
            'counter_amount' => null,
            'responded_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function accepted(): static
    {
        return $this->state(['status' => 'accepted', 'responded_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => 'rejected', 'responded_at' => now()]);
    }

    public function countered(int $counterAmount = null): static
    {
        return $this->state([
            'status' => 'countered',
            'counter_amount' => $counterAmount ?? fake()->numberBetween(10_000_000, 50_000_000_00),
            'counter_message' => fake()->sentence(),
            'responded_at' => now(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(['status' => 'withdrawn', 'responded_at' => now()]);
    }

    public function purchase(): static
    {
        return $this->state(['type' => 'purchase', 'offered_car_id' => null, 'topup_direction' => null]);
    }

    public function swap(Car $offeredCar = null): static
    {
        return $this->state([
            'type' => 'swap',
            'offered_car_id' => $offeredCar?->id ?? Car::factory(),
            'topup_direction' => fake()->randomElement(Offer::TOUP_DIRECTIONS),
        ]);
    }
}