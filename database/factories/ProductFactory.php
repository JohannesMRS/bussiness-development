<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'user_id' => User::factory()->seller(),
            'category_id' => Category::factory(),
            'brand_id' => null,
            'gender' => Gender::Unisex,
            'title' => $title,
            'slug' => Str::slug($title),
            'short_description' => fake()->sentence(),
            'full_description' => fake()->paragraph(),
            'material' => null,
            'price' => 250000,
            'compare_at_price' => null,
            'weight_grams' => 1000,
            'status' => Product::STATUS_APPROVED,
            'rejection_reason' => null,
            'is_featured' => false,
            'views_count' => 0,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Product::STATUS_PENDING]);
    }

    public function rejected(string $reason = 'Foto kurang jelas.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Product::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);
    }
}
