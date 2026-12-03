@props(['item'])
{{-- One cart line. Expects item.variant.product.{images,seller}. Routes and field names are those of CartController. --}}
@php
    $variant = $item->variant;
    $product = $variant->product;
    $maxQuantity = min($variant->stock, (int) config('marketplace.max_quantity_per_item'));
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp
<li {{ $attributes->class(['flex gap-4 py-6']) }}>
    <a href="{{ route('products.show', $product) }}" class="w-24 shrink-0 sm:w-28" tabindex="-1" aria-hidden="true">
        <img src="{{ $product->cover_image_url }}" alt="" width="224" height="280" loading="lazy" decoding="async" class="aspect-[4/5] w-full rounded-md bg-muted object-cover">
    </a>
    <div class="flex min-w-0 flex-1 flex-col">
        <div class="flex items-start justify-between gap-4">
            <h3 class="min-w-0 font-sans text-sm font-semibold leading-snug text-foreground sm:text-base">
                <a href="{{ route('products.show', $product) }}" class="underline-offset-4 hover:underline">{{ $product->title }}</a>
            </h3>
            <p class="shrink-0 text-sm font-semibold tabular-nums text-foreground sm:text-base">{{ $rupiah($item->lineTotal()) }}</p>
        </div>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('shop.cart.variant', ['size' => $variant->size, 'color' => $variant->color]) }}</p>
        <p class="text-sm text-muted-foreground">
            {{ __('shop.cart.unit_price', ['price' => $rupiah($item->unitPrice())]) }}
            @if ($variant->stock <= 3)
                · <span class="text-foreground">{{ __('shop.cart.stock_left', ['count' => $variant->stock]) }}</span>
            @endif
        </p>
        <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-4">
            <form method="POST" action="{{ route('cart.items.update', $item->id) }}" class="flex items-end gap-2">
                @csrf
                @method('PATCH')
                <label for="quantity-{{ $item->id }}" class="sr-only">{{ __('shop.cart.quantity_for', ['name' => $product->title]) }}</label>
                <input id="quantity-{{ $item->id }}" type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ $maxQuantity }}" inputmode="numeric" class="form-control w-20 text-center tabular-nums">
                <x-button type="submit" variant="outline" size="sm" class="min-h-11">{{ __('shop.cart.update') }}</x-button>
            </form>
            <form method="POST" action="{{ route('cart.items.destroy', $item->id) }}">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="ghost" size="sm" class="min-h-11" aria-label="{{ __('shop.cart.remove_item', ['name' => $product->title]) }}">
                    <x-icon name="trash" class="h-4 w-4" />
                    {{ __('shop.cart.remove') }}
                </x-button>
            </form>
        </div>
    </div>
</li>
