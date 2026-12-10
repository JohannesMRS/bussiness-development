<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerProductAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_product_index_only_displays_its_own_products(): void
    {
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();
        $category = Category::create(['name' => 'Jasa', 'slug' => 'jasa']);
        $ownProduct = $this->createProduct($seller, $category, 'Produk Milik Saya');
        $otherProduct = $this->createProduct($otherSeller, $category, 'Produk Seller Lain');

        $response = $this->actingAs($seller)->get(route('filament.seller.resources.produk.index'));

        $response->assertOk()->assertSee($ownProduct->title)->assertDontSee($otherProduct->title);
    }

    public function test_seller_cannot_view_another_sellers_product(): void
    {
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();
        $category = Category::create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        $product = $this->createProduct($otherSeller, $category, 'Produk Rahasia Seller');

        $this->actingAs($seller)
            ->get(route('filament.seller.resources.produk.edit', $product))
            ->assertNotFound();
    }

    private function createProduct(User $seller, Category $category, string $title): Product
    {
        return Product::factory()->for($seller, 'seller')->for($category)->create(['title' => $title]);
    }
}
