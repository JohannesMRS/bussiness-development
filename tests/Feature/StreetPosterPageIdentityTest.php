<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every storefront page gets its own Street Poster character (docs/design-system/design.md "Page identities"),
 * built from the same parts but never the same composition twice. Pages stay calm: no parallax or reveals.
 */
class StreetPosterPageIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function heading(string $html): string
    {
        preg_match('/<h1[^>]*class="([^"]*)"[^>]*>(.*?)<\/h1>/s', $html, $match);

        return $match[1].'|'.trim(preg_replace('/\s+/', ' ', strip_tags($match[2])));
    }

    public function test_catalog_opens_with_a_lime_banner_that_still_shows_the_count(): void
    {
        ProductVariant::factory()->for(Product::factory()->create())->create();

        $html = $this->get(route('catalog.index'))->assertOk()->assertSee('data-page-banner="lime"', false)->getContent();

        $this->assertStringContainsString('font-display', $this->heading($html));
        $this->assertStringContainsString(__('public.catalog.title'), $this->heading($html));
        $this->assertStringContainsString(trans_choice('public.catalog.count', 1, ['count' => 1]), $html);
        $this->assertStringContainsString('id="sort"', $html);
    }

    public function test_store_directory_is_an_asphalt_banner_with_a_lime_title(): void
    {
        $html = $this->get(route('sellers.index'))->assertOk()->assertSee('data-page-banner="asphalt"', false)->getContent();

        $this->assertStringContainsString('font-display', $this->heading($html));
        $this->assertStringContainsString('text-primary', $this->heading($html));
    }

    public function test_a_store_page_highlights_its_name_with_a_lime_marker(): void
    {
        $seller = User::factory()->seller()->create(['bussiness_name' => 'Toko Contoh']);
        Product::factory()->create(['user_id' => $seller->id]);

        $html = $this->get(route('sellers.show', $seller))->assertOk()->assertSee('data-page-banner="marker"', false)->getContent();

        $this->assertStringContainsString('Toko Contoh', $this->heading($html));
        $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*bg-lime[^"]*"[^>]*>\s*Toko Contoh/s', $html);
    }

    public function test_cart_title_carries_the_item_count_in_a_lime_badge(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory()->create())->create(['stock' => 5]);
        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);

        $html = $this->get(route('cart.index'))->assertOk()->assertSee('data-page-banner="count"', false)->getContent();

        $this->assertStringContainsString('font-display', $this->heading($html));
        $this->assertMatchesRegularExpression('/<span[^>]*data-cart-count[^>]*class="[^"]*bg-lime[^"]*"[^>]*>\s*2\s*<\/span>/', $html);
    }

    public function test_product_gallery_sits_on_a_hard_lime_offset_block(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['stock' => 3]);

        $this->get(route('products.show', $product))->assertOk()->assertSee('data-gallery-block', false);
    }

    public function test_account_pages_use_locker_tabs_and_a_display_title(): void
    {
        $customer = User::factory()->customer()->create();

        $html = $this->actingAs($customer)->get(route('account.orders.index'))->assertOk()->getContent();

        $this->assertStringContainsString('font-display', $this->heading($html));
        $this->assertMatchesRegularExpression('/<a[^>]*aria-current="page"[^>]*class="[^"]*bg-lime/', $html);
    }

    public function test_not_found_page_is_a_lime_stage(): void
    {
        $html = $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('data-page-banner="lime"', false)->getContent();

        $this->assertStringContainsString('404', $html);
    }

    public function test_banner_variants_are_not_repeated_across_the_main_pages(): void
    {
        $variants = collect([route('catalog.index') => 'lime', route('sellers.index') => 'asphalt', route('cart.index') => 'count'])
            ->map(function (string $variant, string $url): string {
                $this->get($url)->assertSee('data-page-banner="'.$variant.'"', false);

                return $variant;
            });

        $this->assertCount(3, $variants->unique());
    }

    public function test_banners_do_not_add_motion_to_shop_pages(): void
    {
        foreach ([route('catalog.index'), route('sellers.index'), route('cart.index')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-parallax', $html);
            $this->assertStringNotContainsString('hero-rise', $html);
        }
    }
}
