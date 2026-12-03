<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_shows_compare_price_rating_and_up_to_four_swatches(): void
    {
        $product = Product::factory()->create(['title' => 'Court Low', 'price' => 399000, 'compare_at_price' => 459000]);
        foreach (['Hitam', 'Putih', 'Abu', 'Krem', 'Hijau', 'Biru'] as $color) {
            ProductVariant::factory()->for($product)->create(['color' => $color, 'color_hex' => '#123456', 'stock' => 4]);
        }
        Review::factory()->create(['product_id' => $product->id, 'rating' => 4]);
        Review::factory()->create(['product_id' => $product->id, 'rating' => 5]);

        // Home has no filter sidebar, so every colour name on the page comes from the cards.
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('Rp 399.000')
            ->assertSee('<s class', false)
            ->assertSee('Rp 459.000')
            ->assertSee('4,5')
            ->assertSee('(2)')
            ->assertSee('<span class="sr-only">Krem</span>', false)
            ->assertDontSee('<span class="sr-only">Hijau</span>', false)
            ->assertSee('+2');
    }

    public function test_sale_badge_shows_the_discount_percentage_rounded_down(): void
    {
        $product = Product::factory()->create(['price' => 399000, 'compare_at_price' => 459000]);
        ProductVariant::factory()->for($product)->create(['stock' => 3]);

        // 13,07% off is shown as -13% (never overstate a discount).
        $this->assertSame(13, $product->discountPercent());
        $this->assertNull(Product::factory()->make(['price' => 100000, 'compare_at_price' => null])->discountPercent());
        $this->get(route('home'))->assertOk()->assertSee('-13%');
    }

    public function test_card_wishlist_toggle_is_for_guests_and_customers_and_shows_its_state(): void
    {
        $product = Product::factory()->create(['title' => 'Court Low']);
        ProductVariant::factory()->for($product)->create(['stock' => 3]);
        $toggle = 'action="'.route('account.wishlist.toggle', $product).'"';

        $this->get(route('home'))->assertOk()->assertSee($toggle, false)
            ->assertSee('aria-label="'.__('public.product.wishlist_add_named', ['name' => 'Court Low']).'"', false);

        $customer = User::factory()->customer()->create();
        $customer->wishlist()->attach($product->id);
        $this->actingAs($customer)->get(route('home'))->assertOk()
            ->assertSee('aria-label="'.__('public.product.wishlist_remove_named', ['name' => 'Court Low']).'"', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs(User::factory()->seller()->create())->get(route('home'))->assertOk()->assertDontSee($toggle, false);
    }

    public function test_hidden_reviews_do_not_affect_the_card_rating(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        Review::factory()->create(['product_id' => $product->id, 'rating' => 5]);
        Review::factory()->create(['product_id' => $product->id, 'rating' => 1, 'hidden_at' => now()]);

        $this->get(route('catalog.index'))->assertSee('5,0')->assertSee('(1)');
    }

    public function test_sold_out_badge_wins_over_sale(): void
    {
        $product = Product::factory()->create(['price' => 300000, 'compare_at_price' => 400000]);
        ProductVariant::factory()->for($product)->outOfStock()->create();

        $this->get(route('catalog.index'))
            ->assertSee(__('public.product.badge_soldout'))
            ->assertDontSee('>'.__('public.product.badge_sale').'<', false);
    }

    public function test_product_without_images_uses_the_placeholder(): void
    {
        $product = Product::factory()->create(['title' => 'Tanpa Foto']);
        ProductVariant::factory()->for($product)->create();

        $this->get(route('catalog.index'))
            ->assertSee(ProductImage::PLACEHOLDER_PATH, false)
            ->assertSee('aspect-[4/5]', false);
    }

    public function test_card_query_count_does_not_grow_with_products(): void
    {
        $count = function (int $products): int {
            Product::factory()->count($products)->create()->each(function (Product $product): void {
                ProductVariant::factory()->for($product)->create();
                Review::factory()->create(['product_id' => $product->id]);
            });
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('catalog.index'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $few = $count(3);
        Product::query()->delete();
        $many = $count(12);

        $this->assertSame($few, $many);
    }
}
