<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Sellers\Pages\ListSellers;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Order\OrderStatusService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A customer can also open a store: same account keeps shopping; the store waits for the admin like any seller. */
class CustomerBecomesSellerTest extends TestCase
{
    use RefreshDatabase;

    private function storeForm(array $overrides = []): array
    {
        return [
            'bussiness_name' => 'Rina Kicks',
            'whatsapp_number' => '0812 3456 7890',
            'bussiness_description' => 'Sneakers lokal pilihan.',
            ...$overrides,
        ];
    }

    public function test_a_verified_customer_applies_and_keeps_the_customer_role(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route('account.store'))->assertOk()->assertSee('Buka toko')->assertSee('name="bussiness_name"', false);
        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm())
            ->assertRedirect(route('account.store'));

        $customer->refresh();
        $this->assertSame(User::ROLE_CUSTOMER, $customer->role);
        $this->assertSame(User::SELLER_PENDING, $customer->seller_status);
        $this->assertSame(['Rina Kicks', '6281234567890'], [$customer->bussiness_name, $customer->whatsapp_number]);
        $this->assertTrue($customer->hasStoreApplication());
        $this->assertFalse($customer->isApprovedSeller());

        $this->actingAs($customer)->get(route('account.store'))->assertOk()->assertSee('Menunggu persetujuan admin')->assertDontSee('name="bussiness_name"', false);
        $this->actingAs($customer)->get(route('account.orders.index'))->assertOk();
        $this->actingAs($customer)->get('/seller')->assertRedirect(route('account.store'));
    }

    public function test_an_unverified_customer_verifies_the_email_first(): void
    {
        $customer = User::factory()->customer()->unverified()->create();

        $this->actingAs($customer)->get(route('account.store'))->assertRedirect(route('verification.notice'));
        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm())->assertRedirect(route('verification.notice'));
        $this->assertNull($customer->fresh()->seller_status);
    }

    public function test_the_application_is_validated_and_cannot_be_sent_twice(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm(['bussiness_name' => '', 'whatsapp_number' => '123']))
            ->assertSessionHasErrors(['bussiness_name', 'whatsapp_number']);

        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm());
        $reviewedAt = $customer->fresh()->seller_reviewed_at;
        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm(['bussiness_name' => 'Ganti']))->assertForbidden();
        $this->assertSame('Rina Kicks', $customer->fresh()->bussiness_name);
        $this->assertEquals($reviewedAt, $customer->fresh()->seller_reviewed_at);
    }

    public function test_a_rejected_customer_sees_the_reason_and_can_apply_again(): void
    {
        $customer = User::factory()->customer()->create([
            'seller_status' => User::SELLER_REJECTED, 'seller_rejection_reason' => 'Deskripsi toko terlalu singkat.',
            'bussiness_name' => 'Lama', 'whatsapp_number' => '6281234567890', 'bussiness_description' => 'x',
        ]);

        $this->actingAs($customer)->get(route('account.store'))->assertOk()->assertSee('Deskripsi toko terlalu singkat.')->assertSee('name="bussiness_name"', false);
        $this->actingAs($customer)->post(route('account.store.apply'), $this->storeForm())->assertRedirect(route('account.store'));

        $customer->refresh();
        $this->assertSame(User::SELLER_PENDING, $customer->seller_status);
        $this->assertNull($customer->seller_rejection_reason);
    }

    public function test_admin_reviews_customer_applications_with_the_other_sellers(): void
    {
        $customer = User::factory()->customer()->create($this->pendingStore());
        $plainCustomer = User::factory()->customer()->create();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');

        Livewire::test(ListSellers::class)
            ->assertCanSeeTableRecords([$customer])->assertCanNotSeeTableRecords([$plainCustomer])
            ->callAction(TestAction::make('approve')->table($customer));

        $this->assertTrue($customer->fresh()->isApprovedSeller());
    }

    public function test_an_approved_customer_uses_the_seller_panel_and_still_shops(): void
    {
        $customer = User::factory()->customer()->create([...$this->pendingStore(), 'seller_status' => User::SELLER_APPROVED]);

        $this->actingAs($customer)->get('/seller')->assertOk();
        $this->actingAs($customer)->get(route('account.orders.index'))->assertOk();
        $this->actingAs($customer)->get(route('account.store'))->assertOk()->assertSee(route('filament.seller.pages.dashboard'), false);
        $this->actingAs($customer)->get(route('home'))->assertOk()->assertSee(route('filament.seller.pages.dashboard'), false);
    }

    public function test_an_approved_customer_store_appears_and_handles_its_orders(): void
    {
        $customer = User::factory()->customer()->create([...$this->pendingStore(), 'seller_status' => User::SELLER_APPROVED]);
        $product = Product::factory()->for($customer, 'seller')->create(['title' => 'Sepatu Toko Rina']);
        ProductImage::factory()->for($product)->create();
        ProductVariant::factory()->for($product)->create(['stock' => 5]);

        $this->assertTrue(Product::publiclyVisible()->whereKey($product->id)->exists());
        $this->assertTrue(User::sellers()->whereKey($customer->id)->exists());

        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $order = Order::factory()->for($checkout)->for($customer, 'seller')->create(['status' => OrderStatus::Paid]);
        app(OrderStatusService::class)->transition($order, OrderStatus::Processing, $customer);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_a_pending_store_is_not_public_and_a_seller_cannot_buy_from_their_own_store(): void
    {
        $pending = User::factory()->customer()->create($this->pendingStore());
        $hidden = Product::factory()->for($pending, 'seller')->create();
        $this->assertFalse(Product::publiclyVisible()->whereKey($hidden->id)->exists());

        $owner = User::factory()->customer()->create([...$this->pendingStore(), 'seller_status' => User::SELLER_APPROVED]);
        $own = ProductVariant::factory()->for(Product::factory()->for($owner, 'seller'))->create(['stock' => 5]);

        $this->actingAs($owner)->post(route('cart.items.store'), ['variant_id' => $own->id, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        $this->assertSame(0, $owner->cart?->items()->count() ?? 0);
    }

    /** @return array<string, mixed> */
    private function pendingStore(): array
    {
        return [
            'seller_status' => User::SELLER_PENDING,
            'bussiness_name' => 'Toko Pelanggan',
            'whatsapp_number' => '6281234567890',
            'bussiness_description' => 'Toko milik pelanggan.',
        ];
    }
}
