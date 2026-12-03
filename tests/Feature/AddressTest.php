<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_address_becomes_default_and_a_new_default_replaces_it(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->post(route('account.addresses.store'), $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('account.addresses.store'), $this->payload(['label' => 'Kos', 'is_default' => '1']))->assertSessionHasNoErrors();

        $addresses = $customer->addresses()->get()->keyBy('label');
        $this->assertFalse($addresses['Rumah']->is_default);
        $this->assertTrue($addresses['Kos']->is_default);
        $this->assertSame('6281234567890', $addresses['Rumah']->phone);

        $this->actingAs($customer)->delete(route('account.addresses.destroy', $addresses['Kos']->id));
        $this->assertTrue($addresses['Rumah']->fresh()->is_default);
    }

    public function test_customer_cannot_see_or_change_another_customers_address(): void
    {
        $customer = User::factory()->customer()->create();
        $other = Address::factory()->create();

        $this->actingAs($customer)->get(route('account.addresses.edit', $other->id))->assertNotFound();
        $this->actingAs($customer)->put(route('account.addresses.update', $other->id), $this->payload())->assertNotFound();
        $this->actingAs($customer)->delete(route('account.addresses.destroy', $other->id))->assertNotFound();
        $this->actingAs($customer)->get(route('account.addresses.index'))->assertOk()->assertDontSee($other->street);
        $this->assertModelExists($other);
    }

    public function test_user_id_cannot_be_mass_assigned(): void
    {
        $customer = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        $this->actingAs($customer)->post(route('account.addresses.store'), $this->payload(['user_id' => $other->id]));

        $this->assertSame(1, $customer->addresses()->count());
        $this->assertSame(0, $other->addresses()->count());
    }

    public function test_account_pages_require_a_verified_customer(): void
    {
        $this->get(route('account.addresses.index'))->assertRedirect(route('login'));

        $unverified = User::factory()->customer()->unverified()->create();
        $this->actingAs($unverified)->get(route('account.addresses.index'))->assertRedirect(route('verification.notice'));
        $this->actingAs($unverified)->get(route('checkout.show'))->assertRedirect(route('verification.notice'));

        $this->actingAs(User::factory()->seller()->create())->get(route('account.orders.index'))->assertForbidden();
    }

    public function test_destination_search_returns_matches_for_signed_in_users(): void
    {
        $this->getJson(route('destinations.search', ['q' => 'medan']))->assertUnauthorized();

        $this->actingAs(User::factory()->customer()->create())
            ->getJson(route('destinations.search', ['q' => 'medan']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.label', 'Medan Baru, Medan, Sumatera Utara');
    }

    public function test_seller_can_set_shipping_origin_but_customer_cannot(): void
    {
        $seller = User::factory()->seller()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($seller)->patch(route('profile.update'), [
            'name' => $seller->name,
            'email' => $seller->email,
            'whatsapp_number' => $seller->whatsapp_number,
            'bussiness_name' => $seller->bussiness_name,
            'bussiness_description' => $seller->bussiness_description,
            'origin_destination_id' => 3,
            'origin_label' => 'Gambir, Jakarta Pusat, DKI Jakarta',
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)->patch(route('profile.update'), [
            'name' => $customer->name,
            'email' => $customer->email,
            'origin_destination_id' => 3,
            'origin_label' => 'Gambir',
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, (int) $seller->fresh()->origin_destination_id);
        $this->assertNull($customer->fresh()->origin_destination_id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'label' => 'Rumah',
            'recipient_name' => 'Budi',
            'phone' => '081234567890',
            'destination_id' => 1,
            'destination_label' => 'Medan Baru, Medan, Sumatera Utara',
            'street' => 'Jl. Setia Budi No. 10',
            'postal_code' => '20154',
            ...$overrides,
        ];
    }
}
