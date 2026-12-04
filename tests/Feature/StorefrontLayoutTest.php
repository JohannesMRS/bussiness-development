<?php

namespace Tests\Feature;

use App\Enums\VoucherType;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_has_skip_link_wordmark_and_category_links(): void
    {
        Category::factory()->create(['name' => 'Sneakers', 'slug' => 'sneakers']);
        Category::factory()->create(['name' => 'Hoodie', 'slug' => 'hoodie']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="#main"', false)
            ->assertSee('id="main"', false)
            ->assertSee('URBANRA')
            ->assertSee(route('catalog.index', ['category' => 'sneakers']), false)
            ->assertSee(route('catalog.index', ['category' => 'hoodie']), false);
    }

    public function test_category_links_fall_back_to_the_catalog_when_slugs_are_missing(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('category=sneakers', false)
            ->assertDontSee('category=hoodie', false)
            ->assertSee(__('public.nav.sneakers'));
    }

    public function test_announcement_bar_shows_a_usable_voucher_or_the_default_line_on_every_storefront_page(): void
    {
        Voucher::factory()->create(['code' => 'LEWAT', 'ends_at' => now()->subDay()]);
        Voucher::factory()->create(['code' => 'MATI', 'is_active' => false]);
        Voucher::factory()->create(['code' => 'HABIS', 'starts_at' => now()->addDay()]);

        foreach ([route('home'), route('catalog.index')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-announcement', false)
                ->assertSee(__('public.announcement.default'))
                ->assertDontSee('LEWAT')->assertDontSee('MATI')->assertDontSee('HABIS');
        }

        Voucher::factory()->create(['code' => 'HEMAT20', 'type' => VoucherType::Fixed, 'value' => 20000, 'min_spend' => 150000]);

        // The code is highlighted in its own <strong>, so the sentence is compared without tags.
        $html = $this->get(route('catalog.index'))->assertOk()
            ->assertDontSee(__('public.announcement.default'))
            ->getContent();
        preg_match('/<aside data-announcement.*?<\/aside>/s', $html, $bar);
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($bar[0]))));

        $this->assertStringContainsString(__('public.announcement.voucher_fixed', ['code' => 'HEMAT20', 'amount' => 'Rp 20.000']), $text);
        $this->assertStringContainsString(__('public.announcement.min_spend', ['amount' => 'Rp 150.000']), $text);
    }

    public function test_cart_badge_counts_guest_items_and_hides_when_empty(): void
    {
        $this->get(route('home'))->assertDontSee(__('public.nav.cart_count', ['count' => 0]));

        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);

        $this->get(route('home'))->assertSee(__('public.nav.cart_count', ['count' => 2]));
    }

    public function test_cart_badge_counts_customer_items(): void
    {
        $customer = User::factory()->customer()->create();
        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $this->actingAs($customer)->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 3]);

        // A fresh model, as on a real next request (see docs/issue.md I-35 on the cached `cart` relation).
        $this->actingAs($customer->fresh())->get(route('home'))->assertSee(__('public.nav.cart_count', ['count' => 3]));
    }

    public function test_sellers_do_not_see_a_cart(): void
    {
        $this->actingAs(User::factory()->seller()->create())->get(route('home'))->assertDontSee(route('cart.index'), false);
    }

    public function test_no_campus_branding_on_the_layout(): void
    {
        $this->get(route('catalog.index'))
            ->assertDontSee('HMPS')
            ->assertDontSee('Bussiness Development')
            ->assertDontSee('Politeknik');
    }
}
