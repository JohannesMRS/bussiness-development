<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1, 10) * 50000;
        $shipping = 15000;
        $commission = Order::commissionFor($subtotal, 500);

        return [
            'checkout_id' => Checkout::factory(),
            'seller_id' => User::factory()->seller(),
            'code' => 'CO'.now()->format('ymd').Str::upper(Str::random(6)).'-1',
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'discount' => 0,
            'commission_bp' => 500,
            'commission_amount' => $commission,
            'seller_net' => $subtotal + $shipping - $commission,
            'status' => OrderStatus::PendingPayment,
            'courier_code' => 'flat',
            'courier_name' => 'Kurir Flat',
            'courier_service' => 'REG',
            'shipping_etd' => '2-4',
            'weight_grams' => 1000,
        ];
    }
}
