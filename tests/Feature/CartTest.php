<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_to_cart_and_quantity_is_capped_by_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 3]);

        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 5])->assertSessionHasNoErrors();

        $item = CartItem::sole();
        $this->assertSame(3, $item->quantity);
        $this->assertNull($item->cart->user_id);
        $this->get(route('cart.index'))->assertOk()->assertSee($variant->product->title)->assertSee(__('public.nav.cart_count', ['count' => 3]));
    }

    public function test_unavailable_variants_cannot_be_added(): void
    {
        $soldOut = ProductVariant::factory()->outOfStock()->create();
        $inactive = ProductVariant::factory()->inactive()->create();
        $pending = ProductVariant::factory()->for(Product::factory()->pending())->create();
        $inactiveSeller = ProductVariant::factory()->for(Product::factory()->for(User::factory()->seller()->inactive(), 'seller'))->create();

        foreach ([$soldOut, $inactive, $pending, $inactiveSeller] as $variant) {
            $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        }

        $this->post(route('cart.items.store'), ['variant_id' => 999999, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_quantity_above_the_per_item_limit_is_rejected(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 100]);

        $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 21])->assertSessionHasErrors('quantity');
    }

    public function test_sellers_and_admins_cannot_use_the_cart(): void
    {
        $variant = ProductVariant::factory()->create();

        foreach ([User::factory()->seller()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('cart.index'))->assertForbidden();
            $this->actingAs($user)->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertForbidden();
        }
    }

    public function test_customer_can_update_and_remove_only_their_own_items(): void
    {
        $customer = User::factory()->customer()->create();
        $item = CartItem::factory()->for(Cart::factory()->for($customer))->create(['quantity' => 1]);
        $otherItem = CartItem::factory()->create();

        $this->actingAs($customer)->patch(route('cart.items.update', $item->id), ['quantity' => 4])->assertRedirect(route('cart.index'));
        $this->assertSame(4, $item->fresh()->quantity);

        $this->actingAs($customer)->patch(route('cart.items.update', $otherItem->id), ['quantity' => 4])->assertNotFound();
        $this->actingAs($customer)->delete(route('cart.items.destroy', $otherItem->id))->assertNotFound();
        $this->assertModelExists($otherItem);

        $this->actingAs($customer)->patch(route('cart.items.update', $item->id), ['quantity' => 0]);
        $this->assertModelMissing($item);
    }

    public function test_cart_drops_unavailable_lines_and_lowers_quantities_on_view(): void
    {
        $customer = User::factory()->customer()->create();
        $cart = Cart::factory()->for($customer)->create();
        $gone = CartItem::factory()->for($cart)->create();
        $lowered = CartItem::factory()->for($cart)->create(['quantity' => 5]);
        $gone->variant->update(['stock' => 0]);
        $lowered->variant->update(['stock' => 2]);

        $this->actingAs($customer)->get(route('cart.index'))
            ->assertOk()
            ->assertSee('sudah tidak tersedia')
            ->assertSee('disesuaikan dengan stok');

        $this->assertModelMissing($gone);
        $this->assertSame(2, $lowered->fresh()->quantity);
    }

    public function test_guest_cart_is_merged_into_the_customer_cart_on_login(): void
    {
        $customer = User::factory()->customer()->create();
        $shared = ProductVariant::factory()->create(['stock' => 4]);
        $guestOnly = ProductVariant::factory()->create();
        CartItem::factory()->for(Cart::factory()->for($customer))->create(['product_variant_id' => $shared->id, 'quantity' => 3]);

        $this->post(route('cart.items.store'), ['variant_id' => $shared->id, 'quantity' => 2]);
        $this->post(route('cart.items.store'), ['variant_id' => $guestOnly->id, 'quantity' => 1]);

        $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])->assertSessionHasNoErrors();

        $this->assertSame(1, Cart::count());
        $items = $customer->fresh()->cart->items->keyBy('product_variant_id');
        $this->assertSame(4, $items[$shared->id]->quantity);
        $this->assertSame(1, $items[$guestOnly->id]->quantity);
        $this->assertNull(session(CartService::SESSION_KEY));
    }

    public function test_guest_cart_is_discarded_when_a_seller_logs_in(): void
    {
        $seller = User::factory()->seller()->create();

        $this->post(route('cart.items.store'), ['variant_id' => ProductVariant::factory()->create()->id, 'quantity' => 1]);
        $this->post(route('login'), ['email' => $seller->email, 'password' => 'password']);

        $this->assertDatabaseCount('carts', 0);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_a_cart_created_for_a_user_is_visible_on_the_same_user_object(): void
    {
        $user = User::factory()->customer()->create();
        $service = app(CartService::class);

        $this->assertNull($service->current($user)); // loads the (empty) relation first
        $cart = $service->currentOrCreate($user);

        $this->assertTrue($service->current($user)->is($cart));
    }
}
