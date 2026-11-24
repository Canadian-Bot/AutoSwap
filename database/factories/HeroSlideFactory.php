<?php

namespace Database\Factories;

use App\Enums\HeroPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\HeroSlide>
 */
class HeroSlideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page' => HeroPage::Home,
            'image_path' => 'hero/'.fake()->uuid().'.jpg',
            'heading' => null,
            'subheading' => null,
            'button_label' => null,
            'button_url' => null,
            'overlay' => 40,
            'position' => 0,
            'is_active' => true,
        ];
    }

    public function page(HeroPage $page): static
    {
        return $this->state(['page' => $page]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
