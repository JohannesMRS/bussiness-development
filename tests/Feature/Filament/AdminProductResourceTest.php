<?php

namespace Tests\Feature\Filament;

use App\Filament\Admin\Resources\Products\Pages\CreateProduct;
use App\Filament\Admin\Resources\Products\Pages\EditProduct;
use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'seller_id' => User::factory()->seller()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'brand_id' => Brand::factory()->create()->id,
            'gender' => 'unisex', 'title' => 'Sneakers Uji', 'short_description' => 'Ringkas', 'full_description' => 'Lengkap',
            'price' => 450000, 'weight_grams' => 900,
            'variants' => [['size' => '41', 'color' => 'Hitam', 'stock' => 5], ['size' => '42', 'color' => 'Hitam', 'stock' => 3]],
            'images' => [UploadedFile::fake()->image('depan.jpg'), UploadedFile::fake()->image('samping.jpg')],
            'size_chart' => "EU, Panjang (cm)\n41, 26\n42, 26.5",
            ...$overrides,
        ];
    }

    public function test_admin_creates_an_approved_product_for_a_chosen_seller(): void
    {
        $payload = $this->payload();

        Livewire::test(CreateProduct::class)->fillForm($payload)->call('create')->assertHasNoFormErrors();

        $product = Product::where('title', 'Sneakers Uji')->firstOrFail();
        $this->assertSame([Product::STATUS_APPROVED, $payload['seller_id']], [$product->status, $product->user_id]);
        $this->assertCount(2, $product->images);
        Storage::disk('public')->assertExists($product->images->pluck('path')->all());
        $this->assertSame(['41', '42'], $product->variants->pluck('size')->all());
        $this->assertSame([['41', '26'], ['42', '26.5']], $product->sizeChart->rows);
    }

    public function test_the_form_rejects_missing_photos_duplicate_variants_bad_size_chart_and_low_compare_price(): void
    {
        Livewire::test(CreateProduct::class)->fillForm($this->payload(['images' => []]))->call('create')->assertHasFormErrors(['images']);
        Livewire::test(CreateProduct::class)
            ->fillForm($this->payload(['variants' => [['size' => '41', 'color' => 'Hitam', 'stock' => 1], ['size' => '41', 'color' => 'hitam', 'stock' => 2]]]))
            ->call('create')->assertHasFormErrors(['variants']);
        Livewire::test(CreateProduct::class)->fillForm($this->payload(['size_chart' => "Ukuran, Lebar\nM, 52, 70"]))->call('create')->assertHasFormErrors(['size_chart']);
        Livewire::test(CreateProduct::class)->fillForm($this->payload(['compare_at_price' => 400000]))->call('create')->assertHasFormErrors(['compare_at_price']);
        $this->assertSame(0, Product::count());
    }

    public function test_admin_edits_do_not_change_review_status_and_variants_are_synced(): void
    {
        $product = Product::factory()->create(['status' => Product::STATUS_APPROVED]);
        $keep = ProductVariant::factory()->for($product)->create(['size' => '40', 'color' => 'Putih', 'stock' => 2]);
        ProductVariant::factory()->for($product)->create(['size' => '41', 'color' => 'Putih', 'stock' => 4]);
        ProductImage::factory()->for($product)->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet(['title' => $product->title])
            ->fillForm(['title' => 'Judul Baru', 'price' => 500000, 'variants' => [['id' => $keep->id, 'size' => '40', 'color' => 'Putih', 'stock' => 9]]])
            ->call('save')->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame([Product::STATUS_APPROVED, 'Judul Baru', 500000], [$product->status, $product->title, $product->price]);
        $this->assertSame([9], $product->activeVariants->pluck('stock')->all());
    }

    public function test_the_last_image_cannot_be_removed(): void
    {
        $product = Product::factory()->create();
        $image = ProductImage::factory()->for($product)->create();
        ProductVariant::factory()->for($product)->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['remove_images' => [$image->id]])->call('save')->assertHasFormErrors(['images']);
        $this->assertModelExists($image);
    }

    public function test_admin_approves_rejects_and_features_products(): void
    {
        $product = Product::factory()->create(['status' => Product::STATUS_PENDING]);

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make('reject')->table($product), ['rejection_reason' => ''])->assertHasFormErrors(['rejection_reason' => 'required']);
        Livewire::test(ListProducts::class)->callAction(TestAction::make('reject')->table($product), ['rejection_reason' => 'Foto buram']);
        $this->assertSame([Product::STATUS_REJECTED, 'Foto buram'], [$product->fresh()->status, $product->fresh()->rejection_reason]);

        Livewire::test(ListProducts::class)->callAction(TestAction::make('approve')->table($product));
        $this->assertSame([Product::STATUS_APPROVED, null], [$product->fresh()->status, $product->fresh()->rejection_reason]);

        Livewire::test(ListProducts::class)->callAction(TestAction::make('featured')->table($product));
        $this->assertTrue($product->fresh()->is_featured);
    }

    public function test_deleting_a_product_removes_its_image_files(): void
    {
        $product = Product::factory()->create();
        Storage::disk('public')->put('products/a.jpg', 'x');
        ProductImage::factory()->for($product)->create(['path' => 'products/a.jpg']);

        Livewire::test(ListProducts::class)->callAction(TestAction::make('delete')->table($product));

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing('products/a.jpg');
    }
}
