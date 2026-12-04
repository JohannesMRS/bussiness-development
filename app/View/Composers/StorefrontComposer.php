<?php

namespace App\View\Composers;

use App\Enums\VoucherType;
use App\Models\Category;
use App\Models\User;
use App\Models\Voucher;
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

    /** @var list<string>|null */
    private ?array $announcement = null;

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
            'announcement' => $this->announcement(),
            'announcementCode' => Voucher::usableNow()?->code,
        ]);
    }

    /**
     * The announcement bar: a voucher shoppers can really use, otherwise what every order gets.
     *
     * @return list<string> sentence parts, joined with a separator in the view
     */
    private function announcement(): array
    {
        if ($this->announcement !== null) {
            return $this->announcement;
        }

        $voucher = Voucher::usableNow();

        if ($voucher === null) {
            return $this->announcement = [__('public.announcement.default')];
        }

        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $parts = [$voucher->type === VoucherType::Percent
            ? __('public.announcement.voucher_percent', ['code' => $voucher->code, 'value' => $voucher->value])
            : __('public.announcement.voucher_fixed', ['code' => $voucher->code, 'amount' => $rupiah($voucher->value)])];

        if ($voucher->min_spend > 0) {
            $parts[] = __('public.announcement.min_spend', ['amount' => $rupiah($voucher->min_spend)]);
        }

        return $this->announcement = $parts;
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
