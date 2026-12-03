<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'seller_id' => User::factory()->seller(),
            'amount' => 100000,
            'bank_name' => 'BCA',
            'account_name' => fake()->name(),
            'account_number' => fake()->numerify('##########'),
            'status' => PayoutStatus::Requested,
        ];
    }
}
