<?php

namespace Database\Factories;

use App\Models\User;
use App\Services\Shipping\FlatShippingRateProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ];
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function seller(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_SELLER,
            'seller_status' => User::SELLER_APPROVED,
            'whatsapp_number' => '6281234567890',
            'bussiness_name' => fake()->company(),
            'bussiness_description' => fake()->sentence(),
        ]);
    }

    public function pendingSeller(): static
    {
        return $this->state(fn (array $attributes) => ['seller_status' => User::SELLER_PENDING]);
    }

    public function rejectedSeller(string $reason = 'Data belum memenuhi syarat.'): static
    {
        return $this->state(fn (array $attributes) => [
            'seller_status' => User::SELLER_REJECTED,
            'seller_reviewed_at' => now(),
            'seller_rejection_reason' => $reason,
        ]);
    }

    public function withShippingOrigin(int $destinationId = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'origin_destination_id' => $destinationId,
            'origin_label' => FlatShippingRateProvider::DESTINATIONS[$destinationId] ?? 'Asal pengiriman',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
