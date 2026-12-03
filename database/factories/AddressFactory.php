<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use App\Services\Shipping\FlatShippingRateProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        $destinationId = fake()->randomElement(array_keys(FlatShippingRateProvider::DESTINATIONS));

        return [
            'user_id' => User::factory()->customer(),
            'label' => fake()->randomElement(['Rumah', 'Kos', 'Kantor']),
            'recipient_name' => fake()->name(),
            'phone' => '628'.fake()->numerify('##########'),
            'destination_id' => $destinationId,
            'destination_label' => FlatShippingRateProvider::DESTINATIONS[$destinationId],
            'street' => fake()->streetAddress(),
            'postal_code' => fake()->numerify('#####'),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => ['is_default' => true]);
    }
}
