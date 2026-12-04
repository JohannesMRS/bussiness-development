{{-- Checkout header: no announcement bar, no navigation, no motion (docs/design-system/layout.md). --}}
<a href="#main" class="sr-only z-50 rounded-md bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground focus:not-sr-only focus:fixed focus:start-4 focus:top-4">{{ __('public.nav.skip') }}</a>
<header data-checkout-header class="frame border-b border-border bg-background text-foreground">
    <div class="page-container flex h-16 items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="font-display text-2xl">URBANRA</a>
        <p class="hidden items-center gap-2 text-sm text-muted-foreground sm:flex"><x-icon name="shield-check" class="h-5 w-5 text-primary" />{{ __('shop.checkout.secure') }}</p>
        <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold underline-offset-4 hover:underline"><x-icon name="chevron-left" class="h-4 w-4" />{{ __('shop.checkout.back_to_cart') }}</a>
    </div>
</header>
