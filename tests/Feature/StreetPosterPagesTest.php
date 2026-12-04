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

    public function test_announcement_voucher_code_is_lime_on_asphalt_and_escaped(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('data-announcement-code', false);

        Voucher::factory()->create(['code' => 'HEMAT20']);

        $this->get(route('home'))->assertOk()
            ->assertSee('<strong data-announcement-code class="font-bold text-primary">HEMAT20</strong>', false);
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

        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*bg-lime[^"]*"[^>]*aria-hidden="true"/', $html);
        $this->assertStringContainsString('images/campaign/model-960', $html);
    }
}
