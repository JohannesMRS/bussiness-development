<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Shipping\ShippingRate;
use App\Services\Shipping\ShippingRateProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class CartCheckoutPageTest extends TestCase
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

    public function test_cart_page_shows_summary_and_checkout_action(): void
    {
        $variant = $this->sellerWithVariant(originId: 1, price: 200000);
        $this->putInCart($variant, 2);

        $this->actingAs($this->customer)->get(route('cart.index'))
            ->assertOk()
            ->assertSee(__('shop.summary.title'))
            ->assertSee(__('shop.summary.items'))
            ->assertSee('Rp 400.000')
            ->assertSee(__('shop.summary.shipping_pending'))
            ->assertSee('href="'.route('checkout.show').'"', false)
            ->assertSee(__('shop.cart.checkout'))
            ->assertSee('action="'.route('cart.items.destroy', CartItem::sole()->id).'"', false)
            ->assertSee(__('shop.cart.remove'));
    }

    public function test_checkout_summary_matches_quote_numbers(): void
    {
        $variantA = $this->sellerWithVariant(originId: 1, price: 200000);
        $variantB = $this->sellerWithVariant(originId: 2, price: 150000, priceOverride: 175000);
        $this->putInCart($variantA, 2);
        $this->putInCart($variantB, 1);

        // The cheapest rate of each shipment is preselected, so the server can show a full total before any choice.
        $provider = app(ShippingRateProvider::class);
        $cheapest = fn (int $origin, int $weight): int => min(Arr::map($provider->rates($origin, 2, $weight), fn (ShippingRate $rate): int => $rate->cost));
        $shipping = $cheapest(1, 2000) + $cheapest(2, 1000);
        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');

        $html = $this->actingAs($this->customer)->get(route('checkout.show'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/'.preg_quote(__('shop.summary.items'), '/').'.*?'.preg_quote($rupiah(575000), '/').'/s', $html);
        $this->assertMatchesRegularExpression('/'.preg_quote(__('shop.summary.shipping'), '/').'.*?'.preg_quote($rupiah($shipping), '/').'/s', $html);
        $this->assertMatchesRegularExpression('/'.preg_quote(__('shop.summary.total'), '/').'.*?'.preg_quote($rupiah(575000 + $shipping), '/').'/s', $html);
        $this->assertSame(2, preg_match_all('/<input[^>]*type="radio"[^>]*name="shipping\[\d+\]"[^>]*value="flat:REG"[^>]*checked/', $html));
    }

    public function test_cart_and_checkout_render_in_english(): void
    {
        $this->putInCart($this->sellerWithVariant(originId: 1), 1);

        $this->actingAs($this->customer)->withSession(['locale' => 'en'])->get(route('cart.index'))
            ->assertOk()->assertSee('Order summary')->assertSee('Continue to checkout')->assertSee('Your bag');
        $this->actingAs($this->customer)->withSession(['locale' => 'en'])->get(route('checkout.show'))
            ->assertOk()->assertSee('Order summary')->assertSee('Shipping address')->assertSee('Place order');
    }

    public function test_shop_lang_files_have_identical_keys(): void
    {
        $id = array_keys(Arr::dot(require lang_path('id/shop.php')));
        $en = array_keys(Arr::dot(require lang_path('en/shop.php')));

        $this->assertNotEmpty($id);
        $this->assertSame([], array_values(array_diff($id, $en)), 'Keys missing in en/shop.php');
        $this->assertSame([], array_values(array_diff($en, $id)), 'Keys missing in id/shop.php');
    }

    private function sellerWithVariant(int $originId, int $price = 100000, ?int $priceOverride = null): ProductVariant
    {
        $seller = User::factory()->seller()->withShippingOrigin($originId)->create();
        $product = Product::factory()->for($seller, 'seller')->create(['price' => $price, 'weight_grams' => 1000]);

        return ProductVariant::factory()->for($product)->create(['stock' => 10, 'price_override' => $priceOverride]);
    }

    private function putInCart(ProductVariant $variant, int $quantity): void
    {
        $cart = $this->customer->cart ?? Cart::factory()->for($this->customer)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
        $this->customer->unsetRelation('cart');
    }
}
