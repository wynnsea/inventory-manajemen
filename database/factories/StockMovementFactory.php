<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'item_name' => ucwords(fake()->words(3, true)),
            'unit' => fake()->randomElement(['pcs', 'box', 'pack']),
            'user_id' => User::factory()->admin(),
            'user_name' => fake()->name(),
            'type' => StockMovement::TYPE_OUT,
            'quantity' => fake()->numberBetween(1, 10),
            'stock_before' => 20,
            'stock_after' => fn (array $attributes): int => $attributes['type'] === StockMovement::TYPE_IN
                ? $attributes['stock_before'] + $attributes['quantity']
                : $attributes['stock_before'] - $attributes['quantity'],
            'note' => null,
        ];
    }

    /**
     * Indicate that the movement added stock.
     */
    public function in(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StockMovement::TYPE_IN,
        ]);
    }

    /**
     * Indicate that the movement took stock out.
     */
    public function out(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StockMovement::TYPE_OUT,
        ]);
    }
}
