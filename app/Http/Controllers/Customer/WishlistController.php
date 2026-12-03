<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.wishlist.index', [
            'products' => $request->user()->wishlist()
                ->publiclyVisible()
                ->with(['seller', 'category', 'brand', 'images', 'activeVariants'])
                ->latest('wishlists.created_at')
                ->paginate(12),
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        if ($user->wishlist()->whereKey($product->id)->exists()) {
            $user->wishlist()->detach($product->id);

            return back()->with('status', 'Produk dihapus dari wishlist.');
        }

        // Only products the public can see may be saved; removing (above) always works.
        abort_unless(Product::publiclyVisible()->whereKey($product->id)->exists(), 404);

        $user->wishlist()->syncWithoutDetaching([$product->id]);

        return back()->with('status', 'Produk disimpan ke wishlist.');
    }
}
