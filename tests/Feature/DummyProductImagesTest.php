<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DummyProductImagesTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $categorySlug): Product
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrCreate(['slug' => $categorySlug], ['name' => $categorySlug])->id]);
        $product->images()->create(['path' => ProductImage::PLACEHOLDER_PATH, 'sort_order' => 0]);

        return $product;
    }

    public function test_shoes_get_four_angles_and_hoodies_three_crops_in_4_by_5(): void
    {
        Storage::fake('public');
        $shoe = $this->product('sneakers');
        $hoodie = $this->product('zip-hoodie');

        $this->artisan('media:dummy-products')->assertSuccessful();

        $this->assertSame(4, $shoe->images()->count());
        $this->assertSame(3, $hoodie->images()->count());

        foreach ([...$shoe->images, ...$hoodie->images] as $image) {
            Storage::disk('public')->assertExists($image->path);
            [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($image->path));
            $this->assertSame([800, 1000], [$width, $height], $image->path);
        }

        $this->assertSame([0, 1, 2, 3], $shoe->images()->orderBy('sort_order')->pluck('sort_order')->all());
    }

    public function test_products_with_real_photos_are_left_alone_and_a_rerun_does_not_duplicate(): void
    {
        Storage::fake('public');
        $real = $this->product('sneakers');
        $real->images()->delete();
        $real->images()->create(['path' => 'products/real-upload.jpg', 'sort_order' => 0]);
        $dummy = $this->product('hoodie');

        $this->artisan('media:dummy-products')->assertSuccessful();
        $this->artisan('media:dummy-products')->assertSuccessful();

        $this->assertSame(['products/real-upload.jpg'], $real->images()->pluck('path')->all());
        $this->assertSame(3, $dummy->images()->count());
        $this->assertStringStartsWith('products/dummy/', $dummy->images()->first()->path);
    }

    public function test_products_look_different_from_each_other(): void
    {
        Storage::fake('public');
        $a = $this->product('sneakers');
        $b = $this->product('sneakers');

        $this->artisan('media:dummy-products')->assertSuccessful();

        $this->assertNotSame(
            md5(Storage::disk('public')->get($a->images()->orderBy('sort_order')->first()->path)),
            md5(Storage::disk('public')->get($b->images()->orderBy('sort_order')->first()->path)),
        );
    }
}
