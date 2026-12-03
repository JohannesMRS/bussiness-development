@props(['seller'])
@php
    $storeName = $seller->bussiness_name ?: $seller->name;
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($storeName, 0, 1));
@endphp
<article {{ $attributes->class(['relative flex h-full flex-col rounded-lg border border-border bg-card p-5 transition-colors duration-150 hover:border-input']) }}>
    <div class="flex items-center gap-4">
        @if ($seller->avatar_url)
            <img src="{{ $seller->avatar_url }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-full object-cover">
        @else
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-secondary font-heading text-xl font-bold text-secondary-foreground" aria-hidden="true">{{ $initial }}</span>
        @endif
        <div class="min-w-0">
            <h2 class="break-words font-sans text-lg font-semibold text-foreground">
                <a href="{{ route('sellers.show', $seller->id) }}" class="underline-offset-4 after:absolute after:inset-0 hover:underline">{{ $storeName }}</a>
            </h2>
            <p class="text-sm text-muted-foreground">{{ trans_choice('public.seller.products_count', $seller->approved_products_count, ['count' => $seller->approved_products_count]) }}</p>
        </div>
    </div>
    @if ($seller->bussiness_description)
        <p class="mt-4 line-clamp-3 text-sm leading-6 text-muted-foreground">{{ $seller->bussiness_description }}</p>
    @endif
</article>
