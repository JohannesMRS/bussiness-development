<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Fase 9 / Fase 5: shop, product, checkout, About and auth in the Street Poster direction.
 */
class StreetPosterPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_frames_have_hard_edges(): void
    {
        foreach (['components/product-card.blade.php', 'partials/product/gallery.blade.php'] as $view) {
            $this->assertStringNotContainsString('rounded-lg', File::get(resource_path('views/'.$view)), $view);
        }
    }

    public function test_homepage_does_not_render_the_announcement_bar_when_a_voucher_is_available(): void
    {
        Voucher::factory()->create(['code' => 'HEMAT20']);

        // The homepage no longer advertises vouchers: no announcement bar and no voucher block.
        $this->get(route('home'))->assertOk()
            ->assertDontSee('data-announcement', false)
            ->assertDontSee('HEMAT20');
    }

    public function test_checkout_drops_the_announcement_bar_and_uses_a_simple_header(): void
    {
        $customer = User::factory()->customer()->create();
        Address::factory()->for($customer)->default()->create(['destination_id' => 2]);
        $variant = ProductVariant::factory()->for(Product::factory()->create())->create(['stock' => 5]);
        CartItem::factory()->for(Cart::factory()->for($customer))->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $html = $this->actingAs($customer)->get(route('checkout.show'))->assertOk()->getContent();

        $this->assertStringNotContainsString('data-announcement', $html);
        $this->assertStringContainsString('data-checkout-header', $html);
        $this->assertStringContainsString(__('shop.checkout.secure'), $html);
        $this->assertStringContainsString('href="'.route('cart.index').'"', $html);
        $this->assertStringNotContainsString('data-footer-wordmark', $html);
    }

    public function test_about_hero_uses_display_type_on_the_warm_floor(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();

        preg_match('/<h1[^>]*class="([^"]*)"/', $html, $heading);
        $this->assertStringContainsString('font-display', $heading[1]);
        $this->assertStringContainsString('hero-rise', $heading[1]);
        $this->assertStringContainsString('images/campaign/model-960.png', $html);
        $this->assertStringNotContainsString('images/campaign/casualmodel', $html);
        $this->assertStringContainsString('alt="'.e(__('public.home.hero_alt')).'"', $html);
        $this->assertDoesNotMatchRegularExpression('/data-parallax/', $html);
    }

    public function test_auth_side_panel_is_the_lime_stage_with_the_cutout(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<aside[^>]*data-auth-stage[^>]*class="[^"]*bg-lime/', $html);
        foreach ([route('login'), route('register'), route('register.seller')] as $url) {
            $page = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('images/campaign/model2-547.webp', $page);
            $this->assertStringContainsString('images/campaign/model2-548.png', $page);
            $this->assertStringNotContainsString('images/campaign/model-960', $page);
        }
    }

    public function test_about_page_invites_sellers_to_register_themselves(): void
    {
        $this->get(route('about'))->assertOk()
            ->assertSee(route('register.seller'), false)
            ->assertSee('Daftar sebagai seller')
            ->assertDontSee('dibuat oleh admin');
    }

    public function test_about_steps_are_short_numbered_cards(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();

        foreach (['Pilih ukuran &amp; warna', 'Pembayaran terpercaya', 'Lacak pesanan', 'Terima &amp; konfirmasi'] as $title) {
            $this->assertStringContainsString($title, $html);
        }
        $this->assertSame(4, preg_match_all('/<li[^>]*data-how-step/', $html));
        $this->assertStringContainsString('data-section-heading', $html);
    }

    public function test_return_policy_is_a_can_and_cannot_comparison_with_icons(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-return-yes.*?Bisa diretur/s', $html);
        $this->assertMatchesRegularExpression('/data-return-no.*?Tidak bisa diretur/s', $html);
        $this->assertStringContainsString('data-return-tip', $html);
    }

    public function test_open_a_store_on_about_is_the_same_lime_block_as_the_homepage(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();

        preg_match('/<section id="buka-toko".*?<\/section>/s', $html, $section);
        $this->assertStringContainsString('bg-lime', $section[0]);
        $this->assertStringNotContainsString('bg-asphalt px-6', $section[0]);
    }

    public function test_about_sections_use_editorial_brutalist_layout_without_cards(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();
        preg_match('/<section id="cara-belanja".*<section id="buka-toko"/s', $html, $body);

        // Black rules separate sections, an asymmetric 12-column grid, oversized numbers, and no card surfaces.
        $this->assertGreaterThanOrEqual(2, preg_match_all('/data-editorial-rule/', $body[0]));
        $this->assertStringContainsString('lg:grid-cols-12', $body[0]);
        $this->assertMatchesRegularExpression('/data-how-step.*?font-display[^"]*text-\[clamp\(/s', $body[0]);
        $this->assertStringNotContainsString('bg-card', $body[0]);
    }
}
