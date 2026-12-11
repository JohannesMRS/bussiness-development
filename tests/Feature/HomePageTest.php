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
use App\Models\User;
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

    public function test_interlude_is_a_collage_of_real_product_photos_not_a_model(): void
    {
        $products = Product::factory()->count(4)->create();
        $products->each(fn ($p) => ProductVariant::factory()->for($p)->create());

        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-interlude.*?<\/section>/s', $html, $section);

        $this->assertSame(3, substr_count($section[0], 'data-collage-item'));
        $linked = $products->filter(fn ($p) => str_contains($section[0], 'href="'.route('products.show', $p).'"'));
        $this->assertCount(3, $linked);
        $this->assertStringNotContainsString('model2', $section[0]);
    }

    public function test_interlude_collage_is_omitted_without_products(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<section data-interlude.*?<\/section>/s', $html, $section);

        $this->assertStringNotContainsString('data-collage', $section[0]);
    }

    public function test_footer_closes_with_a_decorative_wordmark(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('data-footer-wordmark', false);
    }

    public function test_hero_copy_invites_discovery_and_never_advertises_a_discount(): void
    {
        ProductVariant::factory()->for(Product::factory()->create(['price' => 300000, 'compare_at_price' => 500000]))->create();

        $this->get(route('home'))->assertOk()
            ->assertSee('Temukan sneakers dan hoodie dari berbagai brand lokal yang punya karakter tersendiri.')
            ->assertSee('Jelajahi berbagai pilihan gaya, temukan produk favoritmu, dan belanja dari banyak toko dalam satu tempat.')
            ->assertDontSee('Diskon hingga')
            ->assertDontSee('Bayar sekali');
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

    public function test_interlude_invites_guests_to_register_and_members_to_the_stores_never_a_voucher(): void
    {
        Voucher::factory()->create(['code' => 'HEMAT20', 'type' => VoucherType::Fixed, 'value' => 20000]);

        $this->get(route('home'))->assertOk()
            ->assertDontSee('HEMAT20')->assertDontSee(__('public.home.voucher_title'))
            ->assertSee(__('public.home.register_title'))
            ->assertSee('href="'.route('register').'"', false);

        $this->actingAs(User::factory()->customer()->create())->get(route('home'))->assertOk()
            ->assertSee(__('public.home.stores_title'))
            ->assertSee('href="'.route('sellers.index').'"', false);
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
