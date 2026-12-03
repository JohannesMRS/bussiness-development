<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AccountPagesLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_render_in_english_with_autocomplete(): void
    {
        $this->withSession(['locale' => 'en'])->get(route('login'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Sign in')
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="current-password"', false)
            // The password show/hide toggle (the theme toggle also has aria-pressed, so match on its label).
            ->assertSee('aria-label="Show password"', false);

        $this->withSession(['locale' => 'en'])->get(route('register'))
            ->assertOk()
            ->assertSee('Create account')
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="new-password"', false);

        $this->withSession(['locale' => 'id'])->get(route('login'))->assertOk()->assertSee('lang="id"', false)->assertSee('Masuk');
    }

    public function test_order_list_status_has_text_label(): void
    {
        $customer = User::factory()->customer()->create();
        $checkout = Checkout::factory()->for($customer, 'customer')->create();
        Order::factory()->for($checkout)->create(['status' => OrderStatus::Shipped]);

        $html = $this->actingAs($customer)->get(route('account.orders.index'))->assertOk()->getContent();

        // The status is written out inside its badge, never conveyed by colour alone.
        $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*rounded[^"]*"[^>]*>\s*'.preg_quote(OrderStatus::Shipped->label(), '/').'\s*<\/span>/', $html);
    }

    public function test_dashboard_pages_stay_indonesian_whatever_the_storefront_locale(): void
    {
        // Seller/admin screens are Indonesian only; a storefront choice of English (or APP_LOCALE=en) must not leak in.
        config(['app.locale' => 'en']);
        $seller = User::factory()->seller()->create();
        $checkout = Checkout::factory()->create();
        $order = Order::factory()->for($checkout)->for($seller, 'seller')->create(['status' => OrderStatus::Shipped]);

        $this->actingAs($seller)->withSession(['locale' => 'en'])->get(route('seller.index'))->assertOk()->assertSee('lang="id"', false);
        $this->actingAs($seller)->withSession(['locale' => 'en'])->get(route('profile.edit'))->assertOk()->assertSee('lang="id"', false);
        $this->actingAs(User::factory()->admin()->create())->withSession(['locale' => 'en'])->get(route('admin.orders.show', $order->code))
            ->assertOk()->assertSee('lang="id"', false)->assertSee(OrderStatus::Shipped->label())->assertDontSee('>Shipped<', false);
    }

    public function test_account_pages_have_no_legacy_colors(): void
    {
        $files = collect(['customer', 'auth', 'profile'])
            ->flatMap(fn (string $dir): array => File::allFiles(resource_path("views/$dir")))
            ->map(fn ($file): string => $file->getPathname())
            ->push(resource_path('views/layouts/guest.blade.php'), resource_path('views/partials/order-detail.blade.php'));
        $hits = $files->filter(fn (string $file): bool => (bool) preg_match('/(text|bg|border)-(slate|blue|amber)-/', File::get($file)))
            ->map(fn (string $file): string => str_replace(base_path().'/', '', $file))
            ->values()
            ->all();

        $this->assertSame([], $hits);
    }
}
