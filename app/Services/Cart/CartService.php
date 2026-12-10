<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Carts for customers (one per user) and guests (keyed by a random token kept in the session).
 */
class CartService
{
    public const SESSION_KEY = 'cart_token';

    public function __construct(private Session $session) {}

    /**
     * The current visitor's cart, or null when they have none yet. Never creates one.
     */
    public function current(?User $user): ?Cart
    {
        if ($user !== null) {
            return $user->cart;
        }

        $token = $this->session->get(self::SESSION_KEY);

        return is_string($token) ? Cart::where('guest_token', $token)->first() : null;
    }

    public function currentOrCreate(?User $user): Cart
    {
        if ($cart = $this->current($user)) {
            return $cart;
        }

        if ($user !== null) {
            $cart = $user->cart()->create();
            // Keep the already-loaded relation in step so later current()/count() calls on this User see the new cart.
            $user->setRelation('cart', $cart);

            return $cart;
        }

        $token = Str::random(40);
        $this->session->put(self::SESSION_KEY, $token);

        $cart = new Cart;
        $cart->guest_token = $token;
        $cart->save();

        return $cart;
    }

    public function count(?User $user): int
    {
        return (int) $this->current($user)?->items()->sum('quantity');
    }

    /**
     * @throws ValidationException when the variant cannot be bought or is out of stock
     */
    public function add(?User $user, ProductVariant $variant, int $quantity): CartItem
    {
        $this->ensurePurchasable($variant);

        $cart = $this->currentOrCreate($user);
        $item = $cart->items()->firstOrNew(['product_variant_id' => $variant->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + $quantity;
        $item->quantity = $this->capQuantity($variant, $wanted);
        $item->save();

        return $item;
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity < 1) {
            $item->delete();

            return;
        }

        $item->quantity = $this->capQuantity($item->variant, $quantity);
        $item->save();
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * Load the cart's items for display or checkout, dropping lines that can no longer be bought and
     * lowering quantities that exceed current stock.
     *
     * @return array{items: Collection<int, CartItem>, notices: list<string>}
     */
    public function refresh(Cart $cart): array
    {
        $notices = [];
        $items = $cart->items()->with(['variant.product.seller', 'variant.product.images'])->get();

        foreach ($items as $index => $item) {
            $variant = $item->variant;

            if (! $this->isPurchasable($variant)) {
                $notices[] = sprintf('%s (%s, %s) sudah tidak tersedia dan dikeluarkan dari keranjang.', $variant->product->title, $variant->size, $variant->color);
                $item->delete();
                $items->forget($index);

                continue;
            }

            if ($item->quantity > $variant->stock) {
                $notices[] = sprintf('Jumlah %s (%s, %s) disesuaikan dengan stok tersisa (%d).', $variant->product->title, $variant->size, $variant->color, $variant->stock);
                $item->quantity = $variant->stock;
                $item->save();
            }
        }

        return ['items' => $items->values(), 'notices' => $notices];
    }

    /**
     * Move the guest cart from this session into the user's cart, adding quantities (capped at stock).
     */
    public function mergeGuestCartInto(User $user): void
    {
        $token = $this->session->pull(self::SESSION_KEY);

        if (! is_string($token)) {
            return;
        }

        $guestCart = Cart::where('guest_token', $token)->with('items.variant.product.seller')->first();

        if ($guestCart === null) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            if ($user->role === User::ROLE_CUSTOMER && $guestCart->items->isNotEmpty()) {
                $cart = $user->cart()->firstOrCreate();

                foreach ($guestCart->items as $guestItem) {
                    if (! $this->isPurchasable($guestItem->variant)) {
                        continue;
                    }

                    $item = $cart->items()->firstOrNew(['product_variant_id' => $guestItem->product_variant_id]);
                    $item->quantity = $this->capQuantity($guestItem->variant, ($item->exists ? $item->quantity : 0) + $guestItem->quantity);
                    $item->save();
                }
            }

            $guestCart->delete();
        });
    }

    public function isPurchasable(ProductVariant $variant): bool
    {
        return $variant->isAvailable()
            && Product::publiclyVisible()->whereKey($variant->product_id)->exists();
    }

    private function ensurePurchasable(ProductVariant $variant): void
    {
        if (! $this->isPurchasable($variant)) {
            throw ValidationException::withMessages(['variant_id' => 'Varian ini sedang tidak tersedia.']);
        }
    }

    private function capQuantity(ProductVariant $variant, int $quantity): int
    {
        return max(1, min($quantity, $variant->stock, (int) config('marketplace.max_quantity_per_item')));
    }
}
