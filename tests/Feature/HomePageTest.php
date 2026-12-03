<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\Catalog\BestSellers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_best_sellers_rank_by_sold_quantity_excluding_unpaid_and_cancelled(): void
    {
        $a = $this->sold('Produk A', 5, OrderStatus::Completed);
        $b = $this->sold('Produk B', 2, OrderStatus::Paid);
        $c = $this->sold('Produk C', 9, OrderStatus::Cancelled);
        $d = $this->sold('Produk D', 7, OrderStatus::PendingPayment);

        $ranked = app(BestSellers::class)->get(8);

        $this->assertSame([$a->id, $b->id], $ranked->take(2)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $c->id, $d->id], $ranked->pluck('id')->all());
    }

    public function test_best_sellers_fill_with_the_newest_without_duplicates(): void
    {
        $sold = $this->sold('Laris', 3, OrderStatus::Shipped);
        $this->travel(1)->days();
        $newest = Product::factory()->create(['title' => 'Paling Baru']);
        Product::factory()->pending()->create(['title' => 'Belum Disetujui']);

        $ranked = app(BestSellers::class)->get(8);

        $this->assertSame([$sold->id, $newest->id], $ranked->pluck('id')->all());
    }

    public function test_home_renders_the_hero_picture_with_webp_srcset(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('type="image/webp"', false)
            ->assertSee('images/campaign/hoodie-1600.webp 1600w', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('alt="'.e(__('public.home.hero_alt')).'"', false)
            ->assertSee(__('public.home.cta'));
    }

    public function test_category_entry_without_products_uses_the_placeholder(): void
    {
        Category::factory()->create(['name' => 'Sneakers', 'slug' => 'sneakers']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('catalog.index', ['category' => 'sneakers']), false)
            ->assertSee(ProductImage::PLACEHOLDER_PATH, false);
    }

    private function sold(string $title, int $quantity, OrderStatus $status): Product
    {
        $product = Product::factory()->create(['title' => $title]);
        ProductVariant::factory()->for($product)->create();
        $order = Order::factory()->create(['status' => $status]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'product_title' => $title, 'quantity' => $quantity]);

        return $product;
    }
}
