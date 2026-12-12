<?php

namespace Database\Factories;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->penjual(),
            'name' => 'Warung '.fake()->unique()->lastName(),
            'address' => fake()->streetAddress(),
            'description' => fake()->sentence(12),
            'open_time' => '08:00',
            'close_time' => '21:00',
            'is_open' => true,
            'is_active' => true,
            'status' => RestaurantStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => RestaurantStatus::Pending, 'is_open' => false]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['is_open' => false]);
    }
}
