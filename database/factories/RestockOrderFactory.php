<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\RestockOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestockOrder>
 */
class RestockOrderFactory extends Factory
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
            'qty_ordered' => fake()->numberBetween(10, 50),
            'unit_price' => fake()->numberBetween(10, 300) * 1000,
            'order_date' => now()->toDateString(),
            'expected_date' => now()->addDays(3)->toDateString(),
            'status' => RestockOrder::STATUS_ORDERED,
        ];
    }

    /**
     * Indicate that the order has been received.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RestockOrder::STATUS_RECEIVED,
        ]);
    }
}
