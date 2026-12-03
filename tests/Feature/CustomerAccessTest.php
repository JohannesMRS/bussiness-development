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
            'admin dashboard' => ['admin.index'],
            'admin products' => ['admin.product.index'],
            'admin sellers' => ['admin.seller.index'],
            'seller dashboard' => ['seller.index'],
            'seller products' => ['seller.product.index'],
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
