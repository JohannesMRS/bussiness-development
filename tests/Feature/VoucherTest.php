<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Voucher\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->customer()->create();
        $this->address = Address::factory()->for($this->customer)->default()->create(['destination_id' => 2]);
    }

    public function test_fixed_voucher_is_split_over_orders_and_paid_by_the_platform(): void
    {
        $voucher = Voucher::factory()->create(['code' => 'HEMAT50', 'value' => 50000]);
        [$sellerA] = $this->inCart(price: 200000);
        [$sellerB] = $this->inCart(price: 100000);

        $this->place([$sellerA->id => 'flat:REG', $sellerB->id => 'flat:REG'], 'hemat50')->assertSessionHasNoErrors();

        $checkout = Checkout::sole();
        $this->assertSame([300000, 30000, 50000, 280000, $voucher->id, 'HEMAT50'], [
            $checkout->items_total, $checkout->shipping_total, $checkout->discount_total, $checkout->grand_total, $checkout->voucher_id, $checkout->voucher_code,
        ]);

        [$orderA, $orderB] = $checkout->orders->all();
        $this->assertSame([33333, 16667], [$orderA->discount, $orderB->discount]);
        // The seller's share ignores the voucher: subtotal + shipping − 5% commission.
        $this->assertSame(200000 + 15000 - 10000, $orderA->seller_net);
        $this->assertSame($checkout->grand_total, (int) $checkout->orders->sum(fn (Order $order): int => $order->subtotal + $order->shipping_cost - $order->discount));
    }

    public function test_percent_voucher_respects_its_cap(): void
    {
        Voucher::factory()->percent(50, maxDiscount: 30000)->create(['code' => 'SETENGAH']);
        [$seller] = $this->inCart(price: 200000);

        $this->place([$seller->id => 'flat:REG'], 'SETENGAH')->assertSessionHasNoErrors();

        $this->assertSame(30000, Checkout::sole()->discount_total);
    }

    public function test_unusable_vouchers_are_rejected_and_nothing_is_saved(): void
    {
        Voucher::factory()->create(['code' => 'MATI', 'is_active' => false]);
        Voucher::factory()->create(['code' => 'NANTI', 'starts_at' => now()->addDay()]);
        Voucher::factory()->create(['code' => 'LEWAT', 'ends_at' => now()->subMinute()]);
        Voucher::factory()->create(['code' => 'MINIMAL', 'min_spend' => 500000]);
        [$seller, $variant] = $this->inCart(price: 200000);

        foreach (['TIDAKADA' => 'tidak valid', 'MATI' => 'tidak valid', 'NANTI' => 'belum berlaku', 'LEWAT' => 'sudah berakhir', 'MINIMAL' => 'minimal belanja'] as $code => $message) {
            $this->place([$seller->id => 'flat:REG'], $code)->assertSessionHasErrors('voucher_code');
            $this->assertVoucherError($message);
        }

        $this->assertDatabaseCount('checkouts', 0);
        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_quota_is_held_by_open_checkouts_and_returned_when_they_close(): void
    {
        $voucher = Voucher::factory()->create(['code' => 'SATU', 'quota' => 1]);
        $other = Checkout::factory()->create(['voucher_id' => $voucher->id, 'payment_status' => PaymentStatus::Pending]);
        [$seller] = $this->inCart(price: 200000);

        $this->place([$seller->id => 'flat:REG'], 'SATU')->assertSessionHasErrors('voucher_code');
        $this->assertVoucherError('Kuota');

        $other->forceFill(['payment_status' => PaymentStatus::Expired])->save();
        $this->place([$seller->id => 'flat:REG'], 'SATU')->assertSessionHasNoErrors();
    }

    public function test_each_customer_uses_a_voucher_only_up_to_its_limit(): void
    {
        $voucher = Voucher::factory()->create(['code' => 'SEKALI']);
        Checkout::factory()->for($this->customer, 'customer')->create(['voucher_id' => $voucher->id, 'payment_status' => PaymentStatus::Paid]);
        [$seller] = $this->inCart(price: 200000);

        $this->place([$seller->id => 'flat:REG'], 'SEKALI')->assertSessionHasErrors('voucher_code');
        $this->assertVoucherError('sudah memakai');
    }

    public function test_checkout_page_previews_the_discount(): void
    {
        Voucher::factory()->create(['code' => 'HEMAT20', 'value' => 20000]);
        $this->inCart(price: 200000);

        $this->actingAs($this->customer)->get(route('checkout.show', ['voucher' => 'hemat20']))
            ->assertOk()
            ->assertSee('Voucher HEMAT20: −Rp 20.000')
            ->assertSee('name="voucher_code" value="HEMAT20"', false);

        $this->actingAs($this->customer)->get(route('checkout.show', ['voucher' => 'SALAH']))->assertOk()->assertSee('Kode voucher tidak valid.');
    }

    public function test_allocation_always_adds_up(): void
    {
        $shares = app(VoucherService::class)->allocate(10000, collect([100, 100, 100]));

        $this->assertSame([3333, 3333, 3334], $shares->all());
        $this->assertSame([0, 0], app(VoucherService::class)->allocate(0, collect([5, 5]))->all());
    }

    public function test_admin_manages_vouchers_with_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $payload = ['code' => ' promo-akhir ', 'type' => 'percent', 'value' => 10, 'max_discount' => 25000, 'min_spend' => 100000, 'quota' => 50, 'per_customer_limit' => 1, 'is_active' => '1'];

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [...$payload, 'value' => 150])->assertSessionHasErrors('value');
        $this->actingAs($admin)->post(route('admin.vouchers.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.vouchers.store'), $payload)->assertSessionHasErrors('code');

        $voucher = Voucher::sole();
        $this->assertSame('PROMO-AKHIR', $voucher->code);

        $this->actingAs($admin)->put(route('admin.vouchers.update', $voucher), [...$payload, 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($voucher->fresh()->is_active);
        $this->actingAs($admin)->get(route('admin.vouchers.index'))->assertOk()->assertSee('PROMO-AKHIR');

        $this->actingAs(User::factory()->seller()->create())->get(route('admin.vouchers.index'))->assertForbidden();
    }

    private function assertVoucherError(string $fragment): void
    {
        $this->assertStringContainsStringIgnoringCase($fragment, (string) session('errors')?->first('voucher_code'));
    }

    /**
     * @return array{User, ProductVariant}
     */
    private function inCart(int $price): array
    {
        $seller = User::factory()->seller()->withShippingOrigin(1)->create();
        $product = Product::factory()->for($seller, 'seller')->create(['price' => $price, 'weight_grams' => 1000]);
        $variant = ProductVariant::factory()->for($product)->create(['stock' => 10]);
        $cart = $this->customer->cart()->first() ?? Cart::factory()->for($this->customer)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        return [$seller, $variant];
    }

    /**
     * @param  array<int, string>  $shipping
     */
    private function place(array $shipping, ?string $voucherCode): TestResponse
    {
        $this->customer->unsetRelation('cart');

        return $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => $shipping,
            'voucher_code' => $voucherCode,
        ]);
    }
}
