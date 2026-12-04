{{-- Product gallery: one large image plus thumbnail buttons. Alpine only swaps the main image. --}}
@php
    $imageUrls = $product->images->isNotEmpty() ? $product->images->map(fn ($image) => $image->url)->values() : collect([$product->cover_image_url]);
    $badge = $product->cardBadge();
@endphp
<div x-data="{ active: 0, images: @js($imageUrls) }" class="space-y-3 lg:sticky lg:top-24 lg:self-start">
    <div data-gallery-block class="relative isolate">
    <div aria-hidden="true" class="absolute inset-0 -z-10 hidden bg-lime lg:block lg:translate-x-3 lg:translate-y-3"></div>
    <div class="relative aspect-[4/5] overflow-hidden bg-muted">
        <img :src="images[active]" src="{{ $imageUrls->first() }}" alt="{{ $product->title }}" width="800" height="1000" fetchpriority="high" decoding="async" class="h-full w-full object-cover">
        @if ($badge)
            <x-badge :variant="$badge" class="absolute start-4 top-4">{{ __('public.product.badge_'.$badge) }}</x-badge>
        @endif
    </div>
    </div>
    @if ($imageUrls->count() > 1)
        <ul class="grid grid-cols-5 gap-2" aria-label="{{ __('public.product.gallery') }}">
            @foreach ($imageUrls as $url)
                <li>
                    <button type="button" @click="active = {{ $loop->index }}"
                        aria-label="{{ __('public.product.show_image', ['n' => $loop->iteration]) }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}" :aria-pressed="(active === {{ $loop->index }}).toString()"
                        class="block w-full overflow-hidden rounded-md border-2 transition-colors"
                        :class="active === {{ $loop->index }} ? 'border-foreground' : 'border-transparent hover:border-border'">
                        <img src="{{ $url }}" alt="" width="160" height="160" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
