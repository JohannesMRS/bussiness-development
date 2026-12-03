<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\Shipping\FlatShippingRateProvider;
use App\Services\Shipping\ShippingRateProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
        $this->customer = User::factory()->customer()->create();
        // Destination 2 (Medan Kota): flat rates are 8.000/kg from the same area, 15.000/kg from elsewhere.
        $this->address = Address::factory()->for($this->customer)->default()->create(['destination_id' => 2]);
    }

    public function test_cart_from_two_sellers_becomes_one_checkout_with_one_order_per_seller(): void
    {
        [$sellerA, $variantA] = $this->sellerWithVariant(originId: 1, price: 200000, stock: 5);
        [$sellerB, $variantB] = $this->sellerWithVariant(originId: 2, price: 150000, stock: 3, priceOverride: 175000);
        $this->putInCart($variantA, 2);
        $this->putInCart($variantB, 1);

        $this->actingAs($this->customer)->get(route('checkout.show'))->assertOk()->assertSee('Rp 30.000')->assertSee('Rp 18.000');

        $response = $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$sellerA->id => 'flat:REG', $sellerB->id => 'flat:EXP'],
        ]);

        $checkout = Checkout::sole();
        $response->assertRedirect(route('account.orders.show', $checkout->code));
        $this->assertSame($this->customer->id, $checkout->user_id);
        $this->assertSame(PaymentStatus::Pending, $checkout->payment_status);
        $this->assertSame(575000, $checkout->items_total);
        $this->assertSame(48000, $checkout->shipping_total);
        $this->assertSame(623000, $checkout->grand_total);
        $this->assertSame(now()->addHours(24)->format('Y-m-d H:i:s'), $checkout->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame($this->address->street, $checkout->shipping_address['street']);

        [$orderA, $orderB] = $checkout->orders->all();
        $this->assertSame([$sellerA->id, 400000, 30000, 500, 20000, 410000, 'REG', 2000], [$orderA->seller_id, $orderA->subtotal, $orderA->shipping_cost, $orderA->commission_bp, $orderA->commission_amount, $orderA->seller_net, $orderA->courier_service, $orderA->weight_grams]);
        $this->assertSame([$sellerB->id, 175000, 18000, 8750, 184250, 'EXP'], [$orderB->seller_id, $orderB->subtotal, $orderB->shipping_cost, $orderB->commission_amount, $orderB->seller_net, $orderB->courier_service]);
        $this->assertSame(OrderStatus::PendingPayment, $orderA->status);
        $this->assertSame($checkout->code.'-1', $orderA->code);

        $item = $orderB->items->sole();
        $this->assertSame([$variantB->product->title, $variantB->sku, 175000, 1, 175000], [$item->product_title, $item->sku, $item->unit_price, $item->quantity, $item->line_total]);

        $this->assertSame(3, $variantA->fresh()->stock);
        $this->assertSame(2, $variantB->fresh()->stock);
        $this->assertSame(0, $this->customer->cart->items()->count());

        $this->actingAs($this->customer)->get(route('account.orders.show', $checkout->code))->assertOk()->assertSee('Rp 623.000');
        $this->actingAs($this->customer)->get(route('account.orders.index'))->assertOk()->assertSee($checkout->code);
    }

    public function test_unknown_or_missing_shipping_choice_is_rejected_without_saving_anything(): void
    {
        [$seller, $variant] = $this->sellerWithVariant(originId: 1);
        $this->putInCart($variant, 1);

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$seller->id => 'flat:GRATIS'],
            'shipping_cost' => 0,
        ])->assertSessionHasErrors("shipping.$seller->id");

        $this->assertDatabaseCount('checkouts', 0);
        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(1, $this->customer->cart->items()->count());
    }

    public function test_stock_sold_out_after_quoting_rolls_back_the_whole_checkout(): void
    {
        [$sellerA, $variantA] = $this->sellerWithVariant(originId: 1, stock: 5);
        [$sellerB, $variantB] = $this->sellerWithVariant(originId: 3, stock: 5);
        $this->putInCart($variantA, 1);
        $this->putInCart($variantB, 2);

        // Another buyer takes the stock while shipping is being priced (before the rows are locked).
        $this->app->instance(ShippingRateProvider::class, new class($variantB) extends FlatShippingRateProvider
        {
            public function __construct(private ProductVariant $variant) {}

            public function rates(int $originId, int $destinationId, int $weightGrams): array
            {
                $this->variant->newQuery()->whereKey($this->variant->id)->update(['stock' => 1]);

                return parent::rates($originId, $destinationId, $weightGrams);
            }
        });

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$sellerA->id => 'flat:REG', $sellerB->id => 'flat:REG'],
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('checkouts', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $variantA->fresh()->stock);
        $this->assertSame(1, $variantB->fresh()->stock);
    }

    public function test_cart_changes_since_viewing_stop_the_checkout_with_a_notice(): void
    {
        [$seller, $variant] = $this->sellerWithVariant(originId: 1, stock: 5);
        $this->putInCart($variant, 4);
        $variant->update(['stock' => 2]);

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$seller->id => 'flat:REG'],
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('checkouts', 0);
        $this->assertSame(2, $this->customer->cart->items()->sole()->quantity);
    }

    public function test_seller_without_shipping_origin_blocks_checkout(): void
    {
        [$seller, $variant] = $this->sellerWithVariant(originId: null);
        $this->putInCart($variant, 1);

        $this->actingAs($this->customer)->get(route('checkout.show'))->assertOk()->assertSee('belum mengatur alamat pengiriman');
        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$seller->id => 'flat:REG'],
        ])->assertSessionHasErrors("shipping.$seller->id");

        $this->assertDatabaseCount('checkouts', 0);
    }

    public function test_customer_cannot_use_another_customers_address_or_view_their_checkout(): void
    {
        [$seller, $variant] = $this->sellerWithVariant(originId: 1);
        $this->putInCart($variant, 1);
        $otherAddress = Address::factory()->create();
        $otherCheckout = Checkout::factory()->create();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $otherAddress->id,
            'shipping' => [$seller->id => 'flat:REG'],
        ])->assertNotFound();

        $this->actingAs($this->customer)->get(route('account.orders.show', $otherCheckout->code))->assertNotFound();
        $this->actingAs($this->customer)->get(route('account.orders.index'))->assertDontSee($otherCheckout->code);
    }

    public function test_checkout_page_redirects_when_cart_is_empty_or_customer_has_no_address(): void
    {
        $this->actingAs($this->customer)->get(route('checkout.show'))->assertRedirect(route('cart.index'));

        $newCustomer = User::factory()->customer()->create();
        $this->actingAs($newCustomer)->get(route('checkout.show'))->assertRedirect(route('account.addresses.create', ['next' => 'checkout']));
    }

    public function test_new_orders_snapshot_the_commission_set_by_admin(): void
    {
        Setting::put(Setting::COMMISSION_BP, '750');
        [$seller, $variant] = $this->sellerWithVariant(originId: 1, price: 200000);
        $this->putInCart($variant, 1);

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'address_id' => $this->address->id,
            'shipping' => [$seller->id => 'flat:REG'],
        ])->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame([750, 15000, 200000 + 15000 - 15000], [$order->commission_bp, $order->commission_amount, $order->seller_net]);
    }

    public function test_commission_is_floored_to_whole_rupiah(): void
    {
        $this->assertSame(4999, Order::commissionFor(99999, 500));
        $this->assertSame(0, Order::commissionFor(19, 500));
    }

    /**
     * @return array{User, ProductVariant}
     */
    private function sellerWithVariant(?int $originId, int $price = 100000, int $stock = 10, ?int $priceOverride = null): array
    {
        $factory = User::factory()->seller();
        $seller = ($originId === null ? $factory : $factory->withShippingOrigin($originId))->create();
        $product = Product::factory()->for($seller, 'seller')->create(['price' => $price, 'weight_grams' => 1000]);
        $variant = ProductVariant::factory()->for($product)->create(['stock' => $stock, 'price_override' => $priceOverride]);

        return [$seller, $variant];
    }

    private function putInCart(ProductVariant $variant, int $quantity): void
    {
        $cart = $this->customer->cart ?? Cart::factory()->for($this->customer)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
        $this->customer->unsetRelation('cart');
    }
}
