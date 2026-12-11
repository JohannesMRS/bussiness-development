<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cart for guests and customers. Sellers and admins cannot shop with their staff accounts.
 */
class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    public function index(Request $request): View
    {
        $this->ensureShopper($request);

        $cart = $this->carts->current($request->user());
        ['items' => $items, 'notices' => $notices] = $cart === null
            ? ['items' => collect(), 'notices' => []]
            : $this->carts->refresh($cart);

        return view('public.cart.index', [
            'items' => $items,
            'notices' => $notices,
            'total' => (int) $items->sum(fn (CartItem $item): int => $item->lineTotal()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureShopper($request);

        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('marketplace.max_quantity_per_item')],
        ]);

        $variant = ProductVariant::find($validated['variant_id']);

        if ($variant === null) {
            return back()->withErrors(['variant_id' => 'Varian ini sedang tidak tersedia.'])->withInput();
        }

        // A customer who also runs a store cannot buy from it (it would pay commission to themselves).
        if ($request->user() !== null && $variant->product()->value('user_id') === $request->user()->id) {
            return back()->withErrors(['variant_id' => __('shop.store_apply.own_product')])->withInput();
        }

        $this->carts->add($request->user(), $variant, (int) $validated['quantity']);

        return back()->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $this->ensureShopper($request);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:'.config('marketplace.max_quantity_per_item')],
        ]);

        $this->carts->updateQuantity($this->findItem($request, $item), (int) $validated['quantity']);

        return redirect()->route('cart.index');
    }

    public function destroy(Request $request, int $item): RedirectResponse
    {
        $this->ensureShopper($request);

        $this->carts->remove($this->findItem($request, $item));

        return redirect()->route('cart.index')->with('status', 'Produk dikeluarkan dari keranjang.');
    }

    private function ensureShopper(Request $request): void
    {
        $user = $request->user();

        abort_if($user !== null && $user->role !== User::ROLE_CUSTOMER, 403, 'Akun seller dan admin tidak dapat berbelanja. Gunakan akun customer.');
    }

    /**
     * Items are looked up through the visitor's own cart, so another cart's item id is simply not found.
     */
    private function findItem(Request $request, int $itemId): CartItem
    {
        $cart = $this->carts->current($request->user());

        abort_if($cart === null, 404);

        return $cart->items()->with('variant')->findOrFail($itemId);
    }
}
