<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_displays_only_approved_products_from_active_sellers(): void
    {
        $category = Category::create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        $activeSeller = User::factory()->seller()->create();
        $inactiveSeller = User::factory()->seller()->create();
        $inactiveSeller->is_active = false;
        $inactiveSeller->save();

        $this->createProduct($activeSeller, $category, 'Produk approved terlihat', Product::STATUS_APPROVED);
        $this->createProduct($activeSeller, $category, 'Produk pending tersembunyi', Product::STATUS_PENDING);
        $this->createProduct($inactiveSeller, $category, 'Produk seller nonaktif tersembunyi', Product::STATUS_APPROVED);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Produk approved terlihat')
            ->assertDontSee('Produk pending tersembunyi')
            ->assertDontSee('Produk seller nonaktif tersembunyi');
    }

    public function test_seller_directory_requires_an_active_seller_with_an_approved_product(): void
    {
        $category = Category::create(['name' => 'Fashion', 'slug' => 'fashion']);
        $activeSeller = User::factory()->seller()->create(['name' => 'Seller Aktif', 'bussiness_name' => 'Toko Aktif']);
        $pendingSeller = User::factory()->seller()->create(['name' => 'Seller Pending', 'bussiness_name' => 'Toko Pending']);
        $inactiveSeller = User::factory()->seller()->create(['name' => 'Seller Nonaktif', 'bussiness_name' => 'Toko Nonaktif']);
        $inactiveSeller->is_active = false;
        $inactiveSeller->save();

        $this->createProduct($activeSeller, $category, 'Produk aktif disetujui', Product::STATUS_APPROVED);
        $this->createProduct($pendingSeller, $category, 'Produk masih pending', Product::STATUS_PENDING);
        $this->createProduct($inactiveSeller, $category, 'Produk owner nonaktif', Product::STATUS_APPROVED);

        $this->get(route('sellers.index'))
            ->assertOk()
            ->assertSee('Toko Aktif')
            ->assertDontSee('Toko Pending')
            ->assertDontSee('Toko Nonaktif');
    }

    private function createProduct(User $seller, Category $category, string $title, string $status): Product
    {
        return Product::factory()->for($seller, 'seller')->for($category)->create([
            'title' => $title,
            'status' => $status,
        ]);
    }
}
