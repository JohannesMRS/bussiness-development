<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function restrictedRoutes(): array
    {
        return [
            'admin dashboard' => ['filament.admin.pages.dashboard'],
            'admin products' => ['filament.admin.resources.produk.index'],
            'admin sellers' => ['filament.admin.resources.seller.index'],
            'seller dashboard' => ['filament.seller.pages.dashboard'],
            'seller products' => ['filament.seller.resources.produk.index'],
        ];
    }

    #[DataProvider('restrictedRoutes')]
    public function test_customers_cannot_open_admin_or_seller_pages(string $routeName): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route($routeName))->assertForbidden();
    }

    public function test_customers_can_open_their_profile(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route('profile.edit'))->assertOk();
    }

    public function test_customer_profile_uses_the_storefront_layout_with_account_tabs(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route('profile.edit'))->assertOk()
            ->assertSee(__('shop.account.nav_label'), false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('account.orders.index'), false)
            ->assertDontSee('data-dashboard-shell', false);
    }

    public function test_customer_profile_copy_follows_the_locale(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->withSession(['locale' => 'en'])->get(route('profile.edit'))->assertOk()
            ->assertSee('Change password')->assertSee('Delete account')->assertSee('Save changes')
            ->assertDontSee('Ganti kata sandi')->assertDontSee('Simpan perubahan');
        $this->actingAs($customer)->withSession(['locale' => 'id'])->get(route('profile.edit'))->assertOk()
            ->assertSee('Ganti kata sandi')->assertSee('Hapus akun');
    }

    public function test_sellers_keep_the_dashboard_layout_on_the_profile_page(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->get(route('profile.edit'))->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertDontSee(__('shop.account.nav_label'), false);
    }

    public function test_customers_can_delete_their_own_account(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertModelMissing($customer);
    }
}
