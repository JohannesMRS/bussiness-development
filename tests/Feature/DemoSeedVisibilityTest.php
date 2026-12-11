<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** On a fresh database (migrations first, then seed) the demo stores must be approved so their products are public. */
class DemoSeedVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_sellers_are_approved_and_their_products_are_public(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::where('role', User::ROLE_SELLER)->where(fn ($q) => $q->whereNull('seller_status')->orWhere('seller_status', '!=', User::SELLER_APPROVED))->count());
        $this->assertGreaterThan(0, Product::publiclyVisible()->count());
    }

    public function test_reseeding_approves_demo_sellers_left_without_a_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::where('role', User::ROLE_SELLER)->update(['seller_status' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Product::publiclyVisible()->count());
    }
}
