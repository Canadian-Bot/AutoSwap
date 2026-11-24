<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuggestTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggests_matching_make_and_model_pairs_with_counts(): void
    {
        Car::factory()->count(2)->create(['make' => 'Toyota', 'model' => 'Camry']);
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla']);
        Car::factory()->create(['make' => 'Honda', 'model' => 'Accord']);

        $response = $this->getJson('/api/suggest?q=toy')->assertOk();

        $this->assertSame(['Toyota Camry', 'Toyota Corolla'], collect($response->json('data'))->pluck('label')->all());
        $this->assertSame(2, $response->json('data.0.count'));
        $this->assertStringContainsString('make=Toyota', $response->json('data.0.url'));
    }

    public function test_multi_word_queries_match_make_and_model(): void
    {
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Camry']);
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Corolla']);

        $this->getJson('/api/suggest?q=toyota cam')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Toyota Camry');
    }

    public function test_ignores_cars_that_are_not_publicly_visible(): void
    {
        Car::factory()->status(CarStatus::Sold)->create(['make' => 'Lexus', 'model' => 'RX 350']);
        Car::factory()->status(CarStatus::Inactive)->create(['make' => 'Lexus', 'model' => 'ES 350']);

        $this->getJson('/api/suggest?q=lexus')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_short_queries_return_nothing(): void
    {
        Car::factory()->create(['make' => 'Toyota', 'model' => 'Camry']);

        $this->getJson('/api/suggest?q=t')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/suggest')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_endpoint_is_throttled(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/suggest?q=to')->assertOk();
        }

        $this->getJson('/api/suggest?q=to')->assertStatus(429);
    }
}
