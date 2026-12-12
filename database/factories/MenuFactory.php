<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->words(2, true)),
            'description' => fake()->sentence(8),
            'price' => fake()->numberBetween(5, 50) * 1000,
            'is_available' => true,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(fn () => ['is_available' => false]);
    }
}
