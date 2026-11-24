<?php

namespace Database\Factories;

use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CarImage>
 */
class CarImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'car_id' => Car::factory(),
            'path' => 'cars/'.fake()->uuid().'.svg',
            'position' => 0,
        ];
    }
}
