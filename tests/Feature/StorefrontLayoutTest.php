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
            ->assertSee('KLASO')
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

    public function test_storefront_pages_do_not_render_the_top_announcement_bar(): void
    {
        Voucher::factory()->create(['code' => 'HEMAT20', 'type' => VoucherType::Fixed, 'value' => 20000, 'min_spend' => 150000]);

        foreach ([route('home'), route('catalog.index')] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('data-announcement', false)
                ->assertDontSee('Ongkir dihitung otomatis · Pembayaran aman via Midtrans');
        }
    }

    public function test_storefront_theme_defaults_to_light_and_keeps_saved_dark_preference(): void
    {
        $this->get(route('home'))
            ->assertSee("document.documentElement.classList.toggle('dark', savedTheme === 'dark');", false)
            ->assertDontSee('prefers-color-scheme');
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

    public function test_signed_in_users_get_an_account_menu_with_logout_on_desktop(): void
    {
        $customer = User::factory()->customer()->create();

        $html = $this->actingAs($customer)->get(route('home'))->assertOk()->getContent();
        preg_match('/<div[^>]*data-account-menu.*?<\/form>/s', $html, $menu);

        $this->assertNotEmpty($menu, 'The header has no account menu.');
        $this->assertStringContainsString(route('logout'), $menu[0]);
        $this->assertStringContainsString(route('account.orders.index'), $menu[0]);
        $this->assertStringContainsString(route('profile.edit'), $menu[0]);
        $this->assertStringContainsString('aria-haspopup="menu"', $menu[0]);
    }

    public function test_guests_keep_a_plain_login_link_instead_of_the_account_menu(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('data-account-menu', $html);
    }
}
