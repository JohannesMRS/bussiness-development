{{--
    Purchase panel. Variant choice is native radios named variant_id, so the form works without JavaScript:
    every colour's sizes are listed. With Alpine, the colour picker narrows the list and the quantity is capped by stock.
--}}
@php
    $variants = $product->activeVariants;
    $colorGroups = $variants->groupBy('color');
    $maxQuantity = (int) config('marketplace.max_quantity_per_item');
    $selected = $variants->firstWhere('id', (int) old('variant_id')) ?? $variants->first(fn ($variant) => $variant->isAvailable()) ?? $variants->first();
    $selectedId = $selected?->isAvailable() ? $selected->id : null;
    $limits = $variants->mapWithKeys(fn ($variant) => [$variant->id => max(1, min($variant->stock, $maxQuantity))]);
    $variantPrices = $variants->filter(fn ($variant) => $variant->price_override)
        ->mapWithKeys(fn ($variant) => [$variant->id => __('public.product.variant_price', ['price' => 'Rp '.number_format((int) $variant->price_override, 0, ',', '.')])]);
    $canBuy = ! auth()->check() || auth()->user()->role === \App\Models\User::ROLE_CUSTOMER;
    $storeName = $product->seller->bussiness_name ?: $product->seller->name;
@endphp
<div class="flex flex-col gap-6">
    <div>
        <p class="eyebrow">{{ $product->brand?->name ?? $storeName }}</p>
        <h1 class="mt-2 text-3xl font-bold leading-tight tracking-tight text-foreground sm:text-4xl">{{ $product->title }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <x-price :amount="$product->price" :compare="$product->compare_at_price" class="text-xl" />
            @if ($reviewCount > 0)
                <a href="#reviews" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline"><x-rating :average="$averageRating" :count="$reviewCount" /></a>
            @else
                <span class="text-sm text-muted-foreground">{{ __('public.product.no_reviews') }}</span>
            @endif
        </div>
        @if ($product->short_description)
            <p class="mt-4 text-base leading-7 text-muted-foreground">{{ $product->short_description }}</p>
        @endif
    </div>

    <form method="POST" action="{{ route('cart.items.store') }}" class="flex flex-col gap-6"
        x-data="{ color: @js($selected?->color), variant: @js($selectedId), quantity: @js(max(1, (int) old('quantity', 1))), limits: @js($limits), prices: @js($variantPrices),
            get max() { return this.limits[this.variant] ?? {{ $maxQuantity }} } }"
        x-init="$watch('variant', () => quantity = Math.min(quantity, max))">
        @csrf

        @if ($colorGroups->count() > 1)
            {{-- Hidden without JavaScript: then every colour's sizes are listed below instead. --}}
            <fieldset hidden :hidden="false">
                <legend class="text-sm font-semibold text-foreground">{{ __('public.product.color') }}: <span class="font-normal text-muted-foreground" x-text="color"></span></legend>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($colorGroups as $colorName => $group)
                        <label class="cursor-pointer">
                            <input type="radio" name="color_choice" value="{{ $colorName }}" x-model="color" class="peer sr-only"
                                @change="variant = @js($group->first(fn ($variant) => $variant->isAvailable())?->id)">
                            <span class="flex min-h-11 items-center gap-2 rounded-md border border-border px-3 text-sm text-foreground transition-colors hover:border-foreground peer-checked:border-foreground peer-checked:ring-1 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2">
                                <x-swatch :hex="$group->first()->color_hex" :label="$colorName" aria-hidden="true" />
                                {{ $colorName }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @foreach ($colorGroups as $colorName => $group)
            <fieldset @if ($colorGroups->count() > 1) x-show="color === @js($colorName)" @endif>
                <legend class="text-sm font-semibold text-foreground">{{ __('public.product.size') }} <span class="font-normal text-muted-foreground">· {{ $colorName }}</span></legend>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($group as $variant)
                        @php($available = $variant->isAvailable())
                        <div>
                            <input type="radio" name="variant_id" value="{{ $variant->id }}" id="variant-{{ $variant->id }}" x-model.number="variant" class="peer sr-only" @checked($variant->id === $selectedId) @disabled(! $available) required>
                            <label for="variant-{{ $variant->id }}" @class([
                                'flex min-h-11 min-w-14 flex-col items-center justify-center rounded-md border border-border px-3 py-1 text-sm font-medium transition-colors',
                                'peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2 peer-checked:border-foreground peer-checked:bg-foreground peer-checked:text-background',
                                'cursor-pointer text-foreground hover:border-foreground' => $available,
                                'cursor-not-allowed bg-muted text-muted-foreground' => ! $available,
                            ])>
                                <span class="sr-only">{{ $variant->size }} · {{ $variant->color }}</span>
                                <span aria-hidden="true" @class(['line-through' => ! $available])>{{ $variant->size }}</span>
                                @if (! $available)
                                    <span class="text-xs font-normal">{{ __('public.product.sold_out') }}</span>
                                @elseif ($variant->stock <= 3)
                                    <span class="text-xs font-normal">{{ __('public.product.stock_left', ['count' => $variant->stock]) }}</span>
                                @endif
                            </label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <p class="-mt-3 text-sm text-muted-foreground" x-show="prices[variant]" x-text="prices[variant]" x-cloak></p>
        <x-input-error :messages="$errors->get('variant_id')" />

        @if ($canBuy)
            <div>
                <label for="quantity" class="text-sm font-semibold text-foreground">{{ __('public.product.quantity') }}</label>
                <div class="mt-2 inline-flex items-center rounded-md border border-input bg-card">
                    <button type="button" class="flex h-11 w-11 items-center justify-center rounded-s-md text-foreground hover:bg-muted disabled:opacity-40" @click="quantity = Math.max(1, quantity - 1)" :disabled="quantity <= 1" aria-label="{{ __('public.product.decrease') }}"><x-icon name="minus" class="h-4 w-4" /></button>
                    <input id="quantity" type="number" name="quantity" value="{{ max(1, (int) old('quantity', 1)) }}" x-model.number="quantity" min="1" max="{{ $maxQuantity }}" :max="max" inputmode="numeric" required
                        class="h-11 w-14 border-0 bg-transparent text-center text-base tabular-nums text-foreground focus:ring-2 focus:ring-ring [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                    <button type="button" class="flex h-11 w-11 items-center justify-center rounded-e-md text-foreground hover:bg-muted disabled:opacity-40" @click="quantity = Math.min(max, quantity + 1)" :disabled="quantity >= max" aria-label="{{ __('public.product.increase') }}"><x-icon name="plus" class="h-4 w-4" /></button>
                </div>
                <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
            </div>

            <x-button type="submit" size="lg" class="w-full" :disabled="$selected === null || ! $variants->contains(fn ($variant) => $variant->isAvailable())">
                <x-icon name="cart" class="h-5 w-5" />
                {{ __('public.product.add_to_bag') }}
            </x-button>
            @if (session('status'))
                <p class="-mt-3 text-sm text-success" role="status">{{ session('status') }}</p>
            @endif
        @else
            <p class="text-sm text-muted-foreground">{{ __('public.product.buyer_only') }}</p>
        @endif
    </form>

    @if ($canBuy)
        <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="-mt-3">
            @csrf
            <x-button type="submit" variant="outline" size="lg" class="w-full" aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}">
                <x-icon name="heart" @class(['h-5 w-5', 'fill-current' => $isWishlisted]) />
                {{ $isWishlisted ? __('public.product.wishlist_remove') : __('public.product.wishlist_add') }}
            </x-button>
        </form>
    @endif

    <ul class="grid gap-3 text-sm">
        @foreach (['payment' => 'shield-check', 'shipping' => 'truck', 'tracking' => 'package'] as $key => $icon)
            <li class="flex items-center gap-3 text-muted-foreground">
                <x-icon :name="$icon" class="h-5 w-5 text-primary" />
                <span><span class="font-medium text-foreground">{{ __('public.home.trust_'.$key.'_title') }}</span> · {{ __('public.home.trust_'.$key.'_body') }}</span>
            </li>
        @endforeach
    </ul>

    <div class="divide-y divide-border border-y border-border">
        @if ($sizeChart = $product->resolvedSizeChart())
            <details class="group py-4">
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between text-sm font-semibold text-foreground [&::-webkit-details-marker]:hidden">
                    {{ __('public.product.size_guide') }}
                    <x-icon name="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180" />
                </summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr>@foreach ($sizeChart->headers as $header)<th scope="col" class="border-b border-border py-2 pe-4 font-semibold text-foreground">{{ $header }}</th>@endforeach</tr></thead>
                        <tbody>@foreach ($sizeChart->rows as $row)<tr class="border-b border-border last:border-0">@foreach ($row as $cell)<td class="py-2 pe-4 tabular-nums text-muted-foreground">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        @endif
        <details class="group py-4">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between text-sm font-semibold text-foreground [&::-webkit-details-marker]:hidden">
                {{ __('public.product.details') }}
                <x-icon name="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180" />
            </summary>
            <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                <div><dt class="text-muted-foreground">{{ __('public.product.brand') }}</dt><dd class="font-medium text-foreground">{{ $product->brand?->name ?? '-' }}</dd></div>
                <div><dt class="text-muted-foreground">{{ __('public.product.gender') }}</dt><dd class="font-medium text-foreground">{{ $product->gender->label() }}</dd></div>
                <div><dt class="text-muted-foreground">{{ __('public.product.material') }}</dt><dd class="font-medium text-foreground">{{ $product->material ?? '-' }}</dd></div>
            </dl>
            @if ($product->full_description)
                <p class="mt-4 whitespace-pre-line text-sm leading-7 text-muted-foreground">{{ $product->full_description }}</p>
            @endif
        </details>
    </div>

    <section aria-labelledby="store-heading" class="flex items-start gap-4 rounded-lg border border-border bg-card p-4">
        @if ($product->seller->avatar_url)
            <img src="{{ $product->seller->avatar_url }}" alt="" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-full object-cover">
        @else
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-muted font-heading font-bold text-foreground" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($storeName, 0, 1)) }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-xs text-muted-foreground">{{ __('public.product.sold_by') }}</p>
            <h2 id="store-heading" class="font-sans text-base font-semibold text-foreground">{{ $storeName }}</h2>
            <div class="mt-1 flex flex-wrap gap-x-4">
                <a href="{{ route('sellers.show', $product->seller->id) }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-primary underline-offset-4 hover:underline">{{ __('public.product.view_profile') }} <x-icon name="arrow-right" class="h-4 w-4" /></a>
                @if ($product->whatsapp_url)
                    <a href="{{ $product->whatsapp_url }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm font-semibold text-foreground underline-offset-4 hover:underline" aria-label="{{ __('public.product.order_for', ['name' => $product->title]) }}">{{ __('public.product.order_whatsapp') }}</a>
                @endif
            </div>
        </div>
    </section>
</div>
