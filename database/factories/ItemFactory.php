<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucwords(fake()->words(3, true)),
            'unit' => fake()->randomElement(['pcs', 'box', 'pack', 'unit', 'rim', 'roll']),
            'ready_stock' => fake()->numberBetween(10, 50),
            'min_stock' => 5,
            'needs_manual_order' => false,
        ];
    }

    /**
     * Indicate that the item is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'ready_stock' => 0,
        ]);
    }

    /**
     * Indicate that the item has low stock (at or below min_stock).
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'ready_stock' => 2,
            'min_stock' => 5,
        ]);
    }

    /**
     * Indicate that the item is manually flagged for ordering.
     */
    public function flaggedForOrder(): static
    {
        return $this->state(fn (array $attributes) => [
            'needs_manual_order' => true,
        ]);
    }
}
