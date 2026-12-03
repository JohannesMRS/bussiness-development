<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Checkout;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Checkout>
 */
class CheckoutFactory extends Factory
{
    public function definition(): array
    {
        $items = fake()->numberBetween(1, 10) * 50000;
        $shipping = 15000;

        return [
            'user_id' => User::factory()->customer(),
            'code' => 'CO'.now()->format('ymd').Str::upper(Str::random(6)),
            'shipping_address' => [
                'label' => 'Rumah',
                'recipient_name' => fake()->name(),
                'phone' => '6281234567890',
                'destination_id' => 1,
                'destination_label' => 'Medan Baru, Medan, Sumatera Utara',
                'street' => fake()->streetAddress(),
                'postal_code' => '20155',
            ],
            'items_total' => $items,
            'shipping_total' => $shipping,
            'discount_total' => 0,
            'grand_total' => $items + $shipping,
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ];
    }
}
