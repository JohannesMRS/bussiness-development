<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerProductWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_seller_submission_is_pending_with_gallery_variants_and_size_chart(): void
    {
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();

        $response = $this->actingAs($seller)->post(route('seller.product.store'), $this->payload([
            'seller_id' => $otherSeller->id,
            'images' => [UploadedFile::fake()->image('depan.jpg'), UploadedFile::fake()->image('samping.jpg')],
            'size_chart' => "EU, Panjang (cm)\n41, 26\n42, 26.5",
        ]));

        $response->assertRedirect(route('seller.product.index'))->assertSessionHasNoErrors();

        $product = Product::where('title', 'Sneakers Uji')->firstOrFail();
        $this->assertSame(Product::STATUS_PENDING, $product->status);
        $this->assertSame($seller->id, $product->user_id);
        $this->assertCount(2, $product->images);
        $this->assertSame([0, 1], $product->images->pluck('sort_order')->all());
        Storage::disk('public')->assertExists($product->images->pluck('path')->all());
        $this->assertSame(['41', '42'], $product->variants->pluck('size')->all());
        $this->assertSame(ProductVariant::makeSku($product->id, '41', 'Hitam'), $product->variants->first()->sku);
        $this->assertSame(['EU', 'Panjang (cm)'], $product->sizeChart->headers);
        $this->assertSame([['41', '26'], ['42', '26.5']], $product->sizeChart->rows);
    }

    public function test_submission_requires_an_image_and_a_variant(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)
            ->post(route('seller.product.store'), $this->payload(['images' => [], 'variants' => []]))
            ->assertSessionHasErrors(['images', 'variants']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_size_and_colour_combinations_are_rejected(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)
            ->post(route('seller.product.store'), $this->payload(['variants' => [
                ['size' => '42', 'color' => 'Hitam', 'stock' => 1],
                ['size' => '42', 'color' => ' hitam ', 'stock' => 2],
            ]]))
            ->assertSessionHasErrors('variants');
    }

    public function test_malformed_size_chart_is_rejected(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)
            ->post(route('seller.product.store'), $this->payload(['size_chart' => "EU, Panjang\n41"]))
            ->assertSessionHasErrors('size_chart');
    }

    public function test_compare_at_price_must_be_higher_than_price(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)
            ->post(route('seller.product.store'), $this->payload(['price' => 300000, 'compare_at_price' => 300000]))
            ->assertSessionHasErrors('compare_at_price');
    }

    public function test_changing_reviewed_details_sends_an_approved_product_back_to_review(): void
    {
        [$seller, $product] = $this->approvedProductWithVariant();

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, ['title' => 'Judul Baru']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_PENDING, $product->fresh()->status);
        $this->assertSame('judul-baru', $product->fresh()->slug);
    }

    public function test_changing_only_price_and_stock_keeps_the_product_approved(): void
    {
        [$seller, $product, $variant] = $this->approvedProductWithVariant();

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'price' => 999000,
                'variants' => [['id' => $variant->id, 'size' => '42', 'color' => 'Hitam', 'stock' => 25]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_APPROVED, $product->fresh()->status);
        $this->assertSame(999000, $product->fresh()->price);
        $this->assertSame(25, $variant->fresh()->stock);
    }

    public function test_any_edit_resubmits_a_rejected_product(): void
    {
        [$seller, $product, $variant] = $this->approvedProductWithVariant(['status' => Product::STATUS_REJECTED, 'rejection_reason' => 'Foto buram.']);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [['id' => $variant->id, 'size' => '42', 'color' => 'Hitam', 'stock' => 3]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_PENDING, $product->fresh()->status);
        $this->assertNull($product->fresh()->rejection_reason);
    }

    public function test_update_syncs_variants_by_updating_adding_and_removing(): void
    {
        [$seller, $product, $kept] = $this->approvedProductWithVariant();
        $removed = ProductVariant::factory()->for($product)->create(['size' => '43', 'color' => 'Hitam']);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [
                    ['id' => $kept->id, 'size' => '42', 'color' => 'Hitam', 'stock' => 4],
                    ['size' => '44', 'color' => 'Putih', 'color_hex' => '#ffffff', 'stock' => 2, 'price_override' => 600000],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($removed);
        $this->assertSame(4, $kept->fresh()->stock);
        $added = $product->variants()->where('size', '44')->firstOrFail();
        $this->assertSame(600000, $added->price_override);
        $this->assertSame(600000, $product->fresh()->effectivePrice($added));
    }

    public function test_two_variants_can_swap_size_and_colour_in_one_save(): void
    {
        [$seller, $product, $first] = $this->approvedProductWithVariant();
        $first->update(['size' => '40', 'color' => 'Hitam', 'stock' => 3, 'sku' => ProductVariant::makeSku($product->id, '40', 'Hitam')]);
        $second = ProductVariant::factory()->for($product)->create(['size' => '41', 'color' => 'Hitam', 'stock' => 7]);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [
                    ['id' => $first->id, 'size' => '41', 'color' => 'Hitam', 'stock' => 3],
                    ['id' => $second->id, 'size' => '40', 'color' => 'Hitam', 'stock' => 7],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('41', $first->fresh()->size);
        $this->assertSame('40', $second->fresh()->size);
        $this->assertSame(7, $product->variants()->where('size', '40')->value('stock'));
    }

    public function test_removing_a_sold_variant_archives_it_and_adding_it_again_revives_the_same_row(): void
    {
        [$seller, $product, $sold] = $this->approvedProductWithVariant();
        $kept = ProductVariant::factory()->for($product)->create(['size' => '43', 'color' => 'Hitam']);
        OrderItem::factory()->create(['product_id' => $product->id, 'product_variant_id' => $sold->id]);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [['id' => $kept->id, 'size' => '43', 'color' => 'Hitam', 'stock' => 3]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertModelExists($sold);
        $this->assertFalse($sold->fresh()->is_active);
        $this->assertSame([$kept->id], $product->activeVariants()->pluck('id')->all());
        $this->get(route('seller.product.edit', $product))->assertSee('\\u0022id\\u0022:'.$kept->id.',', false)->assertDontSee('\\u0022id\\u0022:'.$sold->id.',', false);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [
                    ['id' => $kept->id, 'size' => '43', 'color' => 'Hitam', 'stock' => 3],
                    ['size' => '42', 'color' => 'hitam', 'stock' => 7],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $sold->refresh();
        $this->assertTrue($sold->is_active);
        $this->assertSame(7, $sold->stock);
        $this->assertSame(2, $product->variants()->count());
    }

    public function test_admin_product_list_ignores_array_status_filter(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.product.index', ['status' => ['pending']]))
            ->assertOk();
    }

    public function test_removing_an_image_deletes_its_file_but_the_last_image_cannot_be_removed(): void
    {
        [$seller, $product] = $this->approvedProductWithVariant();
        $first = $product->images()->firstOrFail();
        Storage::disk('public')->put($first->path, 'image');

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, ['remove_images' => [$first->id]]))
            ->assertSessionHasErrors('images');
        Storage::disk('public')->assertExists($first->path);

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'remove_images' => [$first->id],
                'images' => [UploadedFile::fake()->image('baru.jpg')],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($first);
        Storage::disk('public')->assertMissing($first->path);
        $this->assertCount(1, $product->fresh()->images);
    }

    public function test_seller_cannot_attach_another_products_variant_or_image(): void
    {
        [$seller, $product] = $this->approvedProductWithVariant();
        $foreignVariant = ProductVariant::factory()->create();
        $foreignImage = ProductImage::factory()->create();

        $this->actingAs($seller)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, [
                'variants' => [['id' => $foreignVariant->id, 'size' => '40', 'color' => 'Merah', 'stock' => 1]],
                'remove_images' => [$foreignImage->id],
            ]))
            ->assertSessionHasErrors(['variants.0.id', 'remove_images.0']);

        $this->assertSame($foreignVariant->product_id, $foreignVariant->fresh()->product_id);
        $this->assertModelExists($foreignImage);
    }

    public function test_seller_cannot_update_another_sellers_product(): void
    {
        [, $product] = $this->approvedProductWithVariant();
        $intruder = User::factory()->seller()->create();

        $this->actingAs($intruder)
            ->put(route('seller.product.update', $product), $this->updatePayload($product, ['title' => 'Dibajak']))
            ->assertNotFound();

        $this->assertNotSame('Dibajak', $product->fresh()->title);
    }

    public function test_admin_edits_do_not_change_review_status(): void
    {
        [, $product] = $this->approvedProductWithVariant();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.product.update', $product), $this->updatePayload($product, ['title' => 'Dirapikan Admin']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_APPROVED, $product->fresh()->status);
    }

    public function test_admin_creates_an_approved_product_for_a_chosen_seller(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create();

        $this->actingAs($admin)
            ->post(route('admin.product.store'), $this->payload(['seller_id' => $seller->id]))
            ->assertRedirect(route('admin.product.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('title', 'Sneakers Uji')->firstOrFail();
        $this->assertSame($seller->id, $product->user_id);
        $this->assertSame(Product::STATUS_APPROVED, $product->status);
    }

    public function test_deleting_a_product_removes_its_image_files(): void
    {
        [$seller, $product] = $this->approvedProductWithVariant();
        $path = $product->images()->value('path');
        Storage::disk('public')->put($path, 'image');

        $this->actingAs($seller)->delete(route('seller.product.destroy', $product))->assertRedirect();

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_product_forms_and_detail_pages_render_for_seller_and_admin(): void
    {
        [$seller, $product] = $this->approvedProductWithVariant();
        $admin = User::factory()->admin()->create();

        $this->actingAs($seller)->get(route('seller.product.index'))->assertOk()->assertSee('Produk Uji');
        $this->actingAs($seller)->get(route('seller.product.create'))->assertOk();
        $this->actingAs($seller)->get(route('seller.product.edit', $product))->assertOk()->assertSee('remove_images[]', false);
        $this->actingAs($seller)->get(route('seller.product.show', $product))->assertOk()->assertSee($product->variants->first()->sku);
        $this->actingAs($admin)->get(route('admin.product.index'))->assertOk()->assertSee('Produk Uji');
        $this->actingAs($admin)->get(route('admin.product.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.product.edit', $product))->assertOk();
        $this->actingAs($admin)->get(route('admin.product.show', $product))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'category_id' => Category::factory()->create()->id,
            'brand_id' => Brand::factory()->create()->id,
            'gender' => 'unisex',
            'title' => 'Sneakers Uji',
            'short_description' => 'Ringkasan uji.',
            'full_description' => 'Deskripsi uji.',
            'material' => 'Kanvas',
            'price' => 450000,
            'compare_at_price' => 500000,
            'weight_grams' => 1200,
            'images' => [UploadedFile::fake()->image('produk.jpg')],
            'variants' => [
                ['size' => '41', 'color' => 'Hitam', 'color_hex' => '#111111', 'stock' => 5],
                ['size' => '42', 'color' => 'Hitam', 'color_hex' => '#111111', 'stock' => 0],
            ],
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(Product $product, array $overrides = []): array
    {
        return [
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'gender' => $product->gender->value,
            'title' => $product->title,
            'short_description' => $product->short_description,
            'full_description' => $product->full_description,
            'material' => $product->material,
            'price' => $product->price,
            'compare_at_price' => $product->compare_at_price,
            'weight_grams' => $product->weight_grams,
            'variants' => $product->variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'stock' => $variant->stock,
            ])->all(),
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{User, Product, ProductVariant}
     */
    private function approvedProductWithVariant(array $attributes = []): array
    {
        $seller = User::factory()->seller()->create();
        $product = Product::factory()->for($seller, 'seller')->create(['title' => 'Produk Uji', ...$attributes]);
        ProductImage::factory()->for($product)->create();
        $variant = ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 5]);

        return [$seller, $product->fresh(), $variant];
    }
}
