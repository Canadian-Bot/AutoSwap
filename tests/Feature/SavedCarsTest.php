<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Favorite;
use App\Models\User;
use App\Enums\CarStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedCarsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/my/saved')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_visit_saved_cars_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/my/saved');
        $response->assertStatus(200);
        $response->assertSee('Saved cars');
    }

    public function test_saved_cars_shows_empty_state_when_no_favorites(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/my/saved')
            ->assertOk()
            ->assertSee('No saved cars yet')
            ->assertSee('Browse cars');
    }

    public function test_saved_cars_shows_users_favorites(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'title' => '2020 Toyota Camry',
            'price' => 15_000_000_00,
            'city' => 'Lagos',
            'state' => 'Lagos',
        ]);

        $favorite = new Favorite();
        $favorite->user_id = $user->id;
        $favorite->car_id = $car->id;
        $favorite->price_at_save = $car->price;
        $favorite->save();

        $this->actingAs($user);

        $response = $this->get('/my/saved');
        $response->assertOk();

        // Debug: dump the response content to see what's actually rendered
        // $this->assertStringContainsString('2020 Toyota Camry', $response->getContent());

        $response->assertSee('2020 Toyota Camry')
            ->assertSee('₦15,000,000')
            ->assertSee('Lagos, Lagos');
    }

    public function test_price_drop_badge_shows_when_price_falls(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
            'title' => '2020 Toyota Camry',
            'price' => 10_000_000_00, // Current price: ₦10M
            'city' => 'Lagos',
            'state' => 'Lagos',
        ]);

        $favorite = new Favorite();
        $favorite->user_id = $user->id;
        $favorite->car_id = $car->id;
        $favorite->price_at_save = 15_000_000_00; // Saved at ₦15M
        $favorite->save();

        $this->actingAs($user);

        $this->get('/my/saved')
            ->assertOk()
            ->assertSee('33% drop since saved'); // (15-10)/15 = 33%
    }

    public function test_favorite_toggle_endpoint_saves_car(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        // Save the car
        $this->postJson(route('cars.favorite', $car), ['saved' => true])
            ->assertOk()
            ->assertJson(['saved' => true, 'count' => 1]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'car_id' => $car->id,
        ]);
    }

    public function test_favorite_toggle_endpoint_unsaves_car(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $favorite = new Favorite();
        $favorite->user_id = $user->id;
        $favorite->car_id = $car->id;
        $favorite->price_at_save = $car->price;
        $favorite->save();

        $this->actingAs($user);

        // Unsave the car
        $this->postJson(route('cars.favorite', $car), ['saved' => false])
            ->assertOk()
            ->assertJson(['saved' => false, 'count' => 0]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'car_id' => $car->id,
        ]);
    }

    public function test_favorite_toggle_endpoint_flips_state_when_no_saved_param(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        // First call: save
        $this->postJson(route('cars.favorite', $car))
            ->assertOk()
            ->assertJson(['saved' => true, 'count' => 1]);

        // Second call: unsave
        $this->postJson(route('cars.favorite', $car))
            ->assertOk()
            ->assertJson(['saved' => false, 'count' => 0]);
    }

    public function test_cannot_save_own_car(): void
    {
        $user = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($user, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        $this->postJson(route('cars.favorite', $car), ['saved' => true])
            ->assertForbidden();
    }

    public function test_cannot_save_hidden_car(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Inactive,
        ]);

        $this->actingAs($user);

        $this->postJson(route('cars.favorite', $car), ['saved' => true])
            ->assertForbidden();
    }

    public function test_dashboard_shows_saved_count(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $favorite = new Favorite();
        $favorite->user_id = $user->id;
        $favorite->car_id = $car->id;
        $favorite->price_at_save = $car->price;
        $favorite->save();

        $this->actingAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Saved cars')
            ->assertSee('1 saved');
    }

    public function test_saved_cars_page_has_remove_button(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $favorite = new Favorite();
        $favorite->user_id = $user->id;
        $favorite->car_id = $car->id;
        $favorite->price_at_save = $car->price;
        $favorite->save();

        $this->actingAs($user);

        $this->get('/my/saved')
            ->assertOk()
            ->assertSee('data-test="action-unsave"', false);
    }
}