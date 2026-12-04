<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sold_out_size_is_disabled_and_labelled_not_only_by_color(): void
    {
        $product = Product::factory()->create();
        $inStock = ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 5]);
        $soldOut = ProductVariant::factory()->for($product)->outOfStock()->create(['size' => '43', 'color' => 'Hitam']);

        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*type="radio"[^>]*name="variant_id"[^>]*value="'.$soldOut->id.'"[^>]*disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*value="'.$inStock->id.'"[^>]*disabled/', $html);
        // The chip itself says "sold out" in words, not only through strike-through or colour.
        $this->assertMatchesRegularExpression('/<label[^>]*for="variant-'.$soldOut->id.'"[^>]*>.*?'.preg_quote(__('public.product.sold_out'), '/').'.*?<\/label>/s', $html);
    }

    public function test_purchase_panel_states_what_every_order_gets_without_promising_returns(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['stock' => 3]);

        $response = $this->get(route('products.show', $product))->assertOk();

        foreach (['payment', 'shipping', 'tracking'] as $key) {
            $response->assertSee(__('public.home.trust_'.$key.'_title'));
        }
        // Returns are not a feature yet (docs/issue.md Q-03): the page must not claim them.
        // Match visible wording only: a bare 'retur' also matches `return` in the page's Alpine scripts.
        foreach (['Retur', 'Pengembalian', 'returns', 'refund'] as $claim) {
            $response->assertDontSee($claim, false);
        }
    }

    public function test_colour_choices_form_one_radio_group(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 3]);
        ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Putih', 'stock' => 3]);

        // One named group, so arrow keys move between colours like any native radio group.
        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertSame(2, preg_match_all('/<input type="radio" name="color_choice" value="(Hitam|Putih)"/', $html));
    }

    public function test_gallery_thumbnails_have_accessible_labels(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->for($product)->count(2)->sequence(['sort_order' => 1], ['sort_order' => 2])->create();

        $this->get(route('products.show', $product->fresh()))
            ->assertOk()
            ->assertSee('aria-label="'.__('public.product.show_image', ['n' => 1]).'"', false)
            ->assertSee('aria-label="'.__('public.product.show_image', ['n' => 2]).'"', false)
            ->assertSee('aria-pressed', false);
    }

    public function test_size_guide_is_rendered_from_category_chart(): void
    {
        $category = Category::factory()->create();
        SizeChart::factory()->for($category)->create(['headers' => ['EU', 'Panjang kaki (cm)'], 'rows' => [['42', '26.5']]]);
        $product = Product::factory()->create(['category_id' => $category->id]);

        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<details[^>]*>\s*<summary[^>]*>.*?'.preg_quote(__('public.product.size_guide'), '/').'.*?<\/summary>.*?Panjang kaki \(cm\).*?26\.5.*?<\/details>/s', $html);
    }

    public function test_add_to_bag_posts_variant_and_quantity(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create(['size' => '42', 'color' => 'Hitam', 'stock' => 4]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('action="'.route('cart.items.store').'"', false)
            ->assertSee('name="variant_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee(__('public.product.add_to_bag'));

        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasNoErrors();

        $this->assertSame(2, CartItem::sole()->quantity);
    }
}
