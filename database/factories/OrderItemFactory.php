<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(2, 20) * 25000;

        return [
            'order_id' => Order::factory(),
            'product_id' => null,
            'product_variant_id' => null,
            'product_title' => fake()->words(3, true),
            'sku' => 'SKU-'.fake()->numerify('####'),
            'size' => '42',
            'color' => 'Hitam',
            'unit_price' => $price,
            'quantity' => 1,
            'line_total' => $price,
        ];
    }
}
