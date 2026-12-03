@props(['product'])
{{-- Expects Product::withCardData(). Everything essential is visible without hover (docs/design-system/components.md). --}}
@php
    $swatches = $product->cardSwatches();
    $badge = $product->cardBadge();
    $sellerName = $product->seller->bussiness_name ?: $product->seller->name;
@endphp
<article {{ $attributes->class(['group relative flex min-w-0 flex-col']) }}>
    <div class="relative aspect-[4/5] overflow-hidden rounded-md bg-muted">
        <img src="{{ $product->cover_image_url }}" alt="{{ $product->title }}" width="800" height="1000" loading="lazy" decoding="async" class="h-full w-full object-cover">
        @if ($badge)
            <x-badge :variant="$badge" class="absolute start-3 top-3">{{ __('public.product.badge_'.$badge) }}</x-badge>
        @endif
    </div>
    <div class="mt-3 flex min-w-0 flex-1 flex-col gap-1">
        <p class="truncate text-xs font-medium uppercase tracking-wide text-muted-foreground" title="{{ $sellerName }}">{{ $product->brand?->name ?? $sellerName }}</p>
        <h3 class="break-words font-sans text-sm font-semibold leading-snug text-foreground sm:text-base">
            {{-- The stretched link makes the whole card clickable while keeping one tab stop. --}}
            <a href="{{ route('products.show', $product) }}" class="underline-offset-4 after:absolute after:inset-0 group-hover:underline">{{ $product->title }}</a>
        </h3>
        <x-price :amount="$product->price" :compare="$product->compare_at_price" class="text-sm sm:text-base" />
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
