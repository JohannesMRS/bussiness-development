<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'user_id' => User::factory()->customer(),
            'product_id' => null,
            'rating' => fake()->numberBetween(3, 5),
            'body' => fake()->sentence(),
        ];
    }
}
