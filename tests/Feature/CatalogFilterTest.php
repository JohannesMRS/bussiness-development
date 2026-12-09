<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_size_filter_only_shows_products_with_that_size_in_stock(): void
    {
        $inStock = $this->product('Ada Ukuran 42');
        ProductVariant::factory()->for($inStock)->create(['size' => '42', 'stock' => 3]);
        $soldOut = $this->product('Ukuran 42 Habis');
        ProductVariant::factory()->for($soldOut)->outOfStock()->create(['size' => '42']);
        $inactive = $this->product('Ukuran 42 Nonaktif');
        ProductVariant::factory()->for($inactive)->inactive()->create(['size' => '42', 'stock' => 3]);
        $otherSize = $this->product('Hanya Ukuran 40');
        ProductVariant::factory()->for($otherSize)->create(['size' => '40', 'stock' => 3]);

        $this->get(route('catalog.index', ['size' => '42']))
            ->assertOk()
            ->assertSee('Ada Ukuran 42')
            ->assertDontSee('Ukuran 42 Habis')
            ->assertDontSee('Ukuran 42 Nonaktif')
            ->assertDontSee('Hanya Ukuran 40');
    }

    public function test_size_and_colour_must_match_the_same_variant(): void
    {
        $product = $this->product('Hitam 42 Putih 40');
        ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam']);
        ProductVariant::factory()->for($product)->create(['size' => '40', 'color' => 'Putih']);

        $this->get(route('catalog.index', ['size' => '42', 'color' => 'Putih']))->assertDontSee('Hitam 42 Putih 40');
        $this->get(route('catalog.index', ['size' => '42', 'color' => 'Hitam']))->assertSee('Hitam 42 Putih 40');
    }

    public function test_brand_and_category_filters_use_slugs(): void
    {
        $brand = Brand::factory()->create(['slug' => 'northlane']);
        $category = Category::factory()->create(['slug' => 'sneakers']);
        $this->product('Produk Northlane', ['brand_id' => $brand->id, 'category_id' => $category->id]);
        $this->product('Produk Lain');

        $this->get(route('catalog.index', ['brand' => 'northlane']))->assertSee('Produk Northlane')->assertDontSee('Produk Lain');
        $this->get(route('catalog.index', ['category' => 'sneakers']))->assertSee('Produk Northlane')->assertDontSee('Produk Lain');
    }

    public function test_gender_filter_includes_unisex_products(): void
    {
        $this->product('Khusus Pria', ['gender' => Gender::Men]);
        $this->product('Untuk Semua', ['gender' => Gender::Unisex]);
        $this->product('Khusus Wanita', ['gender' => Gender::Women]);

        $this->get(route('catalog.index', ['gender' => 'men']))
            ->assertSee('Khusus Pria')
            ->assertSee('Untuk Semua')
            ->assertDontSee('Khusus Wanita');
    }

    public function test_search_matches_title_brand_and_store_name_case_insensitively(): void
    {
        $this->product('Court Low', ['brand_id' => Brand::factory()->create(['name' => 'Kaliber'])->id]);
        $store = User::factory()->seller()->create(['bussiness_name' => 'Senja Footwear']);
        Product::factory()->for($store, 'seller')->create(['title' => 'Slip On Kanvas']);
        $this->product('Tidak Cocok');

        $this->get(route('catalog.index', ['q' => 'court']))->assertSee('Court Low')->assertDontSee('Tidak Cocok');
        $this->get(route('catalog.index', ['q' => 'KALIBER']))->assertSee('Court Low')->assertDontSee('Tidak Cocok');
        $this->get(route('catalog.index', ['q' => 'senja']))->assertSee('Slip On Kanvas')->assertDontSee('Tidak Cocok');
    }

    public function test_price_range_and_sort(): void
    {
        $this->product('Murah', ['price' => 100000]);
        $this->product('Sedang', ['price' => 300000]);
        $this->product('Mahal', ['price' => 900000]);

        $this->get(route('catalog.index', ['min_price' => 200000, 'max_price' => 500000]))
            ->assertSee('Sedang')
            ->assertDontSee('Murah')
            ->assertDontSee('Mahal');

        $this->get(route('catalog.index', ['sort' => 'price_asc']))->assertSeeInOrder(['Murah', 'Sedang', 'Mahal']);
        $this->get(route('catalog.index', ['sort' => 'price_desc']))->assertSeeInOrder(['Mahal', 'Sedang', 'Murah']);
    }

    public function test_malformed_filter_values_are_ignored(): void
    {
        $this->product('Tetap Tampil');

        $this->get(route('catalog.index', [
            'gender' => 'alien',
            'sort' => 'drop table',
            'min_price' => '-5',
            'max_price' => 'abc',
            'size' => [['nested']],
            'color' => [['nested'], ''],
        ]))->assertOk()->assertSee('Tetap Tampil');
    }

    public function test_product_page_shows_variants_and_falls_back_to_the_category_size_chart(): void
    {
        $category = Category::factory()->create();
        SizeChart::factory()->for($category)->create(['headers' => ['EU', 'Panjang kaki'], 'rows' => [['42', '26.5']]]);
        $product = $this->product('Sepatu Detail', ['category_id' => $category->id, 'compare_at_price' => 400000, 'price' => 300000]);
        ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 2]);
        ProductVariant::factory()->for($product)->outOfStock()->create(['size' => '43', 'color' => 'Hitam']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('42 · Hitam')
            ->assertSee('sisa 2')
            ->assertSee('habis')
            ->assertSee('Panjang kaki')
            ->assertSee('Rp 400.000');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function test_catalog_shows_product_count_and_clear_link_only_when_filtered(): void
    {
        Category::factory()->create(['slug' => 'sneakers', 'name' => 'Sneakers']);
        ProductVariant::factory()->for($this->product('Satu'))->create();
        ProductVariant::factory()->for($this->product('Dua'))->create();

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(trans_choice('public.catalog.count', 2, ['count' => 2]))
            ->assertDontSee(__('public.catalog.clear_all'));

        $this->get(route('catalog.index', ['q' => 'Satu', 'size' => '42']))
            ->assertSee(trans_choice('public.catalog.filters_active', 2, ['count' => 2]))
            ->assertSee(__('public.catalog.clear_all'));
    }

    public function test_empty_result_offers_to_clear_filters(): void
    {
        $this->get(route('catalog.index', ['q' => 'tidak-ada-produk-ini']))
            ->assertOk()
            ->assertSee(__('public.common.no_results_title'))
            ->assertSee('href="'.route('catalog.index').'"', false);
    }

    public function test_size_and_color_filters_are_labelled_choices(): void
    {
        ProductVariant::factory()->for($this->product('Court Low'))->create(['size' => '42', 'color' => 'Hitam', 'color_hex' => '#111111', 'stock' => 2]);

        $this->get(route('catalog.index', ['size' => '42']))
            ->assertSee('<fieldset', false)
            ->assertSee('name="size[]" value="42" checked', false)
            ->assertSee('<span class="sr-only">Hitam</span>', false);
    }

    public function test_several_sizes_can_be_chosen_at_once(): void
    {
        ProductVariant::factory()->for($this->product('Ukuran Empat Puluh'))->create(['size' => '40', 'stock' => 2]);
        ProductVariant::factory()->for($this->product('Ukuran Empat Dua'))->create(['size' => '42', 'stock' => 2]);
        ProductVariant::factory()->for($this->product('Ukuran Empat Empat'))->create(['size' => '44', 'stock' => 2]);

        $this->get(route('catalog.index', ['size' => ['40', '42']]))
            ->assertOk()->assertSee('Ukuran Empat Puluh')->assertSee('Ukuran Empat Dua')->assertDontSee('Ukuran Empat Empat');
        // The old single-value link format keeps working.
        $this->get(route('catalog.index', ['size' => '44']))->assertSee('Ukuran Empat Empat')->assertDontSee('Ukuran Empat Dua');
    }

    public function test_several_colours_combine_with_sizes_on_the_same_variant(): void
    {
        $both = $this->product('Hitam Dan Putih');
        ProductVariant::factory()->for($both)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 2]);
        ProductVariant::factory()->for($both)->create(['size' => '40', 'color' => 'Putih', 'stock' => 2]);
        ProductVariant::factory()->for($this->product('Hanya Merah'))->create(['size' => '42', 'color' => 'Merah', 'stock' => 2]);

        $this->get(route('catalog.index', ['color' => ['Hitam', 'Putih']]))->assertSee('Hitam Dan Putih')->assertDontSee('Hanya Merah');
        $this->get(route('catalog.index', ['size' => ['42'], 'color' => ['Putih']]))->assertDontSee('Hitam Dan Putih');
        $this->get(route('catalog.index', ['size' => ['42', '40'], 'color' => ['Putih']]))->assertSee('Hitam Dan Putih');
    }

    public function test_the_filter_form_uses_checkboxes_and_counts_each_chosen_value(): void
    {
        ProductVariant::factory()->for($this->product('Sepatu Uji'))->create(['size' => '42', 'color' => 'Hitam', 'stock' => 2]);

        $html = $this->get(route('catalog.index', ['size' => ['42', '40']]))->assertOk()->getContent();

        $this->assertStringContainsString('type="checkbox" name="size[]" value="42" checked', $html);
        $this->assertStringNotContainsString('type="radio" name="size"', $html);
        $this->assertStringNotContainsString('type="radio" name="color"', $html);
    }

    private function product(string $title, array $attributes = []): Product
    {
        return Product::factory()->create(['title' => $title, ...$attributes]);
    }
}
