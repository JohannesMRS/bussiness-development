<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\View\View;

/**
 * Data the storefront header needs on every public page: cart count and the category shortcuts.
 */
class StorefrontComposer
{
    /** Header shortcut => category slug it filters by. */
    public const CATEGORY_SHORTCUTS = ['sneakers' => 'sneakers', 'hoodies' => 'hoodie'];

    /** @var array<string, string>|null */
    private ?array $categoryUrls = null;

    public function __construct(private CartService $carts) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        // Only guests and customers shop, so only they see the cart.
        $showCart = $user === null || $user->role === User::ROLE_CUSTOMER;

        $view->with([
            'showCart' => $showCart,
            'cartCount' => $showCart ? $this->carts->count($user) : 0,
            'navCategories' => $this->categoryUrls(),
        ]);
    }

    /**
     * A shortcut whose category was renamed or deleted falls back to the whole catalogue instead of an empty filter.
     *
     * @return array<string, string>
     */
    private function categoryUrls(): array
    {
        if ($this->categoryUrls !== null) {
            return $this->categoryUrls;
        }

        $existing = Category::whereIn('slug', self::CATEGORY_SHORTCUTS)->pluck('slug')->all();

        return $this->categoryUrls = array_map(
            fn (string $slug): string => in_array($slug, $existing, true)
                ? route('catalog.index', ['category' => $slug])
                : route('catalog.index'),
            self::CATEGORY_SHORTCUTS,
        );
    }
}
