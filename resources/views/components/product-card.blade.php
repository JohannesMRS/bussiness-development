@props(['product', 'mediaAspect' => 'aspect-[4/5]'])
{{-- Expects Product::withCardData(). Everything essential is visible without hover (docs/design-system/components.md). --}}
@php
    $swatches = $product->cardSwatches();
    $badge = $product->cardBadge();
    $sellerName = $product->seller->bussiness_name ?: $product->seller->name;
    $viewer = auth()->user();
    $canSave = $viewer === null || $viewer->role === \App\Models\User::ROLE_CUSTOMER;
    $saved = $viewer !== null && $canSave && in_array($product->id, $viewer->wishlistIds(), true);
@endphp
<article {{ $attributes->class(['group relative flex min-w-0 flex-col']) }}>
    <div data-product-media class="relative {{ $mediaAspect }} overflow-hidden bg-muted">
        <img src="{{ $product->cover_image_url }}" alt="{{ $product->title }}" width="800" height="1000" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
        @if ($badge === 'sale')
            <x-badge variant="sale" class="absolute start-3 top-3"><span class="sr-only">{{ __('public.product.badge_sale') }}</span>-{{ $product->discountPercent() }}%</x-badge>
        @elseif ($badge)
            <x-badge :variant="$badge" class="absolute start-3 top-3">{{ __('public.product.badge_'.$badge) }}</x-badge>
        @endif
        @if ($canSave)
            {{-- Sits above the stretched title link (z-10) so it stays its own control. --}}
            <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="absolute end-2 top-2 z-10">
                @csrf
                <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                    aria-label="{{ __($saved ? 'public.product.wishlist_remove_named' : 'public.product.wishlist_add_named', ['name' => $product->title]) }}"
                    class="flex h-11 w-11 items-center justify-center rounded-md bg-background/90 text-foreground transition-colors duration-150 hover:bg-background">
                    <x-icon name="heart" @class(['h-5 w-5', 'fill-current' => $saved]) />
                </button>
            </form>
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-1 pt-3">
        <p class="truncate text-xs text-muted-foreground" title="{{ $sellerName }}">{{ $product->brand?->name ?? $sellerName }}</p>
        <h3 class="break-words font-sans text-sm font-medium leading-snug text-foreground sm:text-base">
            {{-- The stretched link makes the whole card clickable while keeping one tab stop. --}}
            <a href="{{ route('products.show', $product) }}" class="underline-offset-4 after:absolute after:inset-0 group-hover:underline">{{ $product->title }}</a>
        </h3>
        <x-price :amount="$product->price" :compare="$product->compare_at_price" class="text-sm font-semibold tabular-nums sm:text-base" />
        <div class="mt-1 flex min-h-5 flex-wrap items-center justify-between gap-2">
            @if ($swatches->isNotEmpty())
                <span class="flex items-center gap-1.5">
                    @foreach ($swatches->take(4) as $swatch)
                        <x-swatch :hex="$swatch['hex']" :label="$swatch['label']" size="sm" />
                    @endforeach
                    @if ($swatches->count() > 4)
                        <span class="text-xs text-muted-foreground">{{ __('public.product.more_colors', ['count' => $swatches->count() - 4]) }}</span>
                    @endif
                </span>
            @endif
            <x-rating :average="$product->rating_avg" :count="(int) $product->rating_count" class="text-xs" />
        </div>
    </div>
</article>
