<?php

namespace Database\Factories;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\Transmission;
use App\Models\User;
use App\Support\CarCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Car>
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        $entry = fake()->randomElement(CarCatalog::all());
        $cities = CarCatalog::cities();
        $state = fake()->randomElement(array_keys($cities));
        $condition = fake()->randomElement(CarCondition::cases());
        $year = $condition === CarCondition::BrandNew ? fake()->numberBetween(2024, 2026) : fake()->numberBetween(2012, 2023);

        return [
            'user_id' => User::factory(),
            'title' => null,
            'make' => $entry['make'],
            'model' => $entry['model'],
            'year' => $year,
            'price' => self::priceFor($entry['price'], $condition, $year) * 100,
            'mileage_km' => $condition === CarCondition::BrandNew ? fake()->numberBetween(0, 50) : fake()->numberBetween(25_000, 180_000),
            'condition' => $condition,
            'transmission' => fake()->randomElement([Transmission::Automatic, Transmission::Automatic, Transmission::Automatic, Transmission::Manual]),
            'fuel_type' => $entry['fuel'],
            'body_type' => $entry['body'],
            'color' => fake()->randomElement(CarCatalog::colors()),
            'state' => $state,
            'city' => fake()->randomElement($cities[$state]),
            'vin' => strtoupper(fake()->bothify('?##??#####??#####')),
            'description' => fake()->paragraph(4),
            'open_to_swap' => false,
            'swap_preferences' => null,
            'featured' => false,
            'status' => CarStatus::Active,
            'views' => fake()->numberBetween(0, 900),
        ];
    }

    /** Rough naira price from a Tokunbo base price, condition and age, rounded to ₦50k. */
    public static function priceFor(int $baseNaira, CarCondition $condition, int $year): int
    {
        $multiplier = match ($condition) {
            CarCondition::BrandNew => 1.6,
            CarCondition::ForeignUsed => 1.0,
            CarCondition::NigerianUsed => 0.65,
        };
        $ageFactor = max(0.45, 1 - (2023 - min($year, 2023)) * 0.045);

        return (int) (round($baseNaira * $multiplier * $ageFactor / 50_000) * 50_000);
    }

    public function swappable(string $preferences = 'Open to SUVs of similar value.'): static
    {
        return $this->state(['open_to_swap' => true, 'swap_preferences' => $preferences]);
    }

    public function featured(): static
    {
        return $this->state(['featured' => true]);
    }

    public function status(CarStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
