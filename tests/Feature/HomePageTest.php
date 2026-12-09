<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\VoucherType;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Voucher;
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

    public function test_home_renders_the_model_cutout_on_a_lime_stage(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-hero', false)
            ->assertSee('bg-lime', false)
            ->assertSee('type="image/webp"', false)
            ->assertSee('images/campaign/model-1600.webp 1600w', false)
            ->assertSee('images/campaign/model-960.png', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertDontSee('data-hero-block', false)
            ->assertSee('alt="'.e(__('public.home.hero_alt')).'"', false)
            ->assertSee(__('public.home.cta'))
            ->assertDontSee('images/campaign/hoodie', false);
    }

    public function test_hero_heading_reads_in_full_and_klaso_is_the_decorative_outline(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $html, $heading);
        // Display type is uppercased by CSS, so the words are compared without case.
        $this->assertSame(mb_strtolower(__('public.home.title')), mb_strtolower(trim(preg_replace('/\s+/', ' ', strip_tags($heading[1])))));
        $this->assertMatchesRegularExpression('/<span[^>]*aria-hidden="true"[^>]*>\s*'.preg_quote(__('public.brand.name'), '/').'\s*<\/span>/', $html);
    }

    public function test_value_strip_and_category_doors_follow_the_stage(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-value-strip', $html);
        $this->assertGreaterThan(strpos($html, 'data-hero'), strpos($html, 'data-value-strip'));
        $this->assertGreaterThan(strpos($html, 'data-value-strip'), strpos($html, 'data-category-doors'));
    }

    public function test_interlude_uses_the_group_photo_on_the_warm_floor(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('data-interlude', false)
            ->assertSee('images/campaign/casualmodel-1200.png', false)
            ->assertSee('alt="'.e(__('public.home.interlude_alt')).'"', false);
    }

    public function test_footer_closes_with_a_decorative_wordmark(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('data-footer-wordmark', false);
    }

    public function test_hero_headline_uses_the_real_biggest_discount_or_the_new_collection_line(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(__('public.home.title_new'))->assertDontSee(__('public.home.title_sale', ['percent' => 0]));

        ProductVariant::factory()->for(Product::factory()->create(['price' => 300000, 'compare_at_price' => 500000]))->create();
        ProductVariant::factory()->for(Product::factory()->create(['price' => 90000, 'compare_at_price' => 100000]))->create();
        Product::factory()->pending()->create(['price' => 10000, 'compare_at_price' => 100000]);

        // 40% is the largest discount among public products; the pending product's 90% must not be advertised.
        $this->get(route('home'))->assertOk()
            ->assertSee(__('public.home.title_sale', ['percent' => 40]))
            ->assertDontSee('90%');
    }

    public function test_hero_proof_line_counts_public_products_and_stores_and_hides_when_empty(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('data-stat', false);

        $product = Product::factory()->create();
        Product::factory()->create(['user_id' => $product->user_id]);
        Product::factory()->create();
        Product::factory()->pending()->create();

        $this->get(route('home'))->assertOk()
            ->assertSee('data-stat', false)
            ->assertSee(__('public.home.stats_line', [
                'products' => trans_choice('public.home.stats_products', 3, ['count' => 3]),
                'stores' => trans_choice('public.home.stats_stores', 2, ['count' => 2]),
            ]));
    }

    public function test_trust_bar_lists_what_the_shop_really_offers(): void
    {
        $response = $this->get(route('home'))->assertOk();

        foreach (['payment', 'shipping', 'tracking', 'stores'] as $key) {
            $response->assertSee(__('public.home.trust_'.$key.'_title'));
        }
    }

    public function test_promo_tile_shows_an_active_voucher_or_invites_guests_to_register(): void
    {
        Voucher::factory()->create(['code' => 'LEWAT', 'ends_at' => now()->subDay()]);
        Voucher::factory()->create(['code' => 'MATI', 'is_active' => false]);

        $this->get(route('home'))->assertOk()
            ->assertDontSee('LEWAT')->assertDontSee('MATI')
            ->assertSee(__('public.home.register_title'))
            ->assertSee('href="'.route('register').'"', false);

        Voucher::factory()->create(['code' => 'HEMAT20', 'type' => VoucherType::Fixed, 'value' => 20000, 'min_spend' => 150000]);

        $this->get(route('home'))->assertOk()
            ->assertSee('HEMAT20')
            ->assertSee(__('public.home.voucher_fixed', ['amount' => 'Rp 20.000']))
            ->assertSee(__('public.home.voucher_min_spend', ['amount' => 'Rp 150.000']));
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
