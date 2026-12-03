@extends('layouts.public')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $onSale = $maxDiscount > 0;
@endphp

@section('content')
    {{-- Editorial hero (docs/design-system/design.md "Homepage signature"): deep green, one uppercase campaign line, one model photo, one primary action. --}}
    <section class="bg-deep text-white" aria-labelledby="hero-title">
        <div class="page-container grid lg:min-h-[min(calc(100dvh-7.5rem),52rem)] lg:grid-cols-[1.05fr_1fr] lg:gap-8">
            <div class="flex flex-col justify-center py-12 sm:py-16 lg:py-20">
                <h1 id="hero-title" class="text-balance font-heading text-[clamp(3.5rem,9vw,8rem)] font-extrabold uppercase leading-[0.88] tracking-tight">{{ __('public.home.title') }}</h1>
                <p class="mt-6 max-w-md text-lg font-semibold leading-7">{{ $onSale ? __('public.home.title_sale', ['percent' => $maxDiscount]) : __('public.home.title_new') }}</p>
                <p class="mt-3 max-w-md text-base leading-7 text-white/80">{{ __('public.home.lead') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <x-button :href="route('catalog.index')" variant="inverse" size="lg">{{ __('public.home.cta') }}<x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                    <a href="{{ route('about') }}#cara-belanja" class="inline-flex min-h-12 items-center text-sm font-semibold text-white underline underline-offset-4 hover:text-white/80">{{ __('public.home.how_cta') }}</a>
                </div>
                @if ($productCount > 0)
                    <p data-stat class="mt-8 text-sm text-white/70">{{ __('public.home.stats_line', [
                        'products' => trans_choice('public.home.stats_products', $productCount, ['count' => $productCount]),
                        'stores' => trans_choice('public.home.stats_stores', $storeCount, ['count' => $storeCount]),
                    ]) }}</p>
                @endif
            </div>
            {{-- The cut-out sits flush on the bottom edge (the source photo is cropped at the knees). --}}
            <div class="relative min-h-[18rem] sm:min-h-[26rem]">
                <div class="absolute inset-x-0 bottom-0 top-2 lg:top-12">
                    @include('partials.home.campaign-picture', ['fit' => 'object-contain', 'position' => '50% 100%', 'alt' => __('public.home.hero_alt'), 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'priority' => true])
                </div>
            </div>
        </div>
    </section>

    {{-- Value strip: what every order really gets. Plain text, no boxes. --}}
    <div class="border-b border-border">
        <ul class="page-container grid grid-cols-2 gap-x-6 gap-y-4 py-5 lg:grid-cols-4" aria-label="{{ __('public.home.trust_label') }}">
            @foreach (['payment' => 'shield-check', 'shipping' => 'truck', 'tracking' => 'package', 'stores' => 'store'] as $key => $icon)
                <li class="flex items-start gap-3">
                    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 text-primary" />
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-foreground">{{ __('public.home.trust_'.$key.'_title') }}</span>
                        <span class="block text-sm text-muted-foreground">{{ __('public.home.trust_'.$key.'_body') }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="categories-title">
        <x-section-heading id="categories-title" :title="__('public.home.categories_heading')" />
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($categoryEntries as $entry)
                <a href="{{ $entry['url'] }}" class="group relative block overflow-hidden rounded-lg bg-muted">
                    <img src="{{ $entry['image'] }}" alt="" width="800" height="1000" loading="lazy" decoding="async" class="aspect-[4/5] w-full object-cover transition-transform duration-300 group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:group-hover:scale-100 sm:aspect-[4/3]">
                    <span class="absolute inset-x-4 bottom-4 flex items-center justify-between gap-3 rounded-md bg-background px-4 py-3 sm:inset-x-5 sm:bottom-5">
                        <span class="font-heading text-xl font-bold text-foreground sm:text-2xl">{{ $entry['label'] }}</span>
                        <span class="inline-flex items-center gap-1 text-sm font-semibold text-foreground group-hover:underline">{{ __('public.home.category_cta', ['name' => $entry['label']]) }}<x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="new-title">
        <x-section-heading id="new-title" :title="__('public.home.new_heading')" :href="route('catalog.index', ['sort' => 'newest'])" :link-label="__('public.common.view_all')" />
        @include('partials.home.product-grid', ['products' => $newProducts])
    </section>

    {{-- Editorial campaign banner. Its offer is real: a usable voucher, else an account invite for guests, else the stores. --}}
    <section class="page-container pt-16 sm:pt-24" aria-labelledby="campaign-title">
        <div class="grid overflow-hidden rounded-lg bg-forest text-white md:grid-cols-2">
            <div class="flex flex-col justify-center p-8 sm:p-12">
                @if ($promoVoucher)
                    <h2 id="campaign-title" class="font-heading text-3xl font-bold leading-tight sm:text-4xl">{{ __('public.home.voucher_title') }}</h2>
                    <p class="mt-4 text-2xl font-semibold">
                        {{ $promoVoucher->type === \App\Enums\VoucherType::Percent ? __('public.home.voucher_percent', ['value' => $promoVoucher->value]) : __('public.home.voucher_fixed', ['amount' => $rupiah($promoVoucher->value)]) }}
                        @if ($promoVoucher->type === \App\Enums\VoucherType::Percent && $promoVoucher->max_discount)
                            <span class="text-base font-normal text-white/80">({{ __('public.home.voucher_max', ['amount' => $rupiah($promoVoucher->max_discount)]) }})</span>
                        @endif
                    </p>
                    <p class="mt-5 inline-flex flex-wrap items-center gap-3 self-start rounded-md border border-white/40 px-4 py-2">
                        <span class="text-sm text-white/80">{{ __('public.home.voucher_code_label') }}</span>
                        <span class="font-mono text-lg font-bold tracking-wider">{{ $promoVoucher->code }}</span>
                    </p>
                    <p class="mt-4 max-w-md text-sm leading-6 text-white/80">
                        @if ($promoVoucher->min_spend > 0){{ __('public.home.voucher_min_spend', ['amount' => $rupiah($promoVoucher->min_spend)]) }}. @endif
                        {{ __('public.home.voucher_note') }}
                    </p>
                    <div class="mt-8"><x-button :href="route('catalog.index')" variant="inverse">{{ __('public.home.voucher_cta') }}</x-button></div>
                @else
                    @php($invite = auth()->guest() ? 'register' : 'stores')
                    <h2 id="campaign-title" class="font-heading text-3xl font-bold leading-tight sm:text-4xl">{{ __('public.home.'.$invite.'_title') }}</h2>
                    <p class="mt-4 max-w-md leading-7 text-white/80">{{ __('public.home.'.$invite.'_body') }}</p>
                    <div class="mt-8"><x-button :href="$invite === 'register' ? route('register') : route('sellers.index')" variant="inverse">{{ __('public.home.'.$invite.'_cta') }}</x-button></div>
                @endif
            </div>
            <div class="aspect-[4/3] bg-deep md:aspect-auto md:min-h-[26rem]">
                <img src="{{ $categoryEntries['hoodies']['image'] }}" alt="" width="800" height="800" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="best-title">
        <x-section-heading id="best-title" :title="__('public.home.best_heading')" :href="route('catalog.index')" :link-label="__('public.common.view_all')" />
        @include('partials.home.product-grid', ['products' => $bestSellers->take(4)])
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="story-title">
        <div class="grid gap-10 border-t border-border pt-12 md:grid-cols-2">
            <div>
                <h2 id="story-title" class="font-heading text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ __('public.home.story_heading') }}</h2>
                <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('public.home.story_body') }}</p>
            </div>
            <div class="rounded-lg bg-secondary p-6 sm:p-8">
                <h2 class="font-heading text-2xl font-bold text-secondary-foreground">{{ __('public.home.seller_heading') }}</h2>
                <p class="mt-3 leading-7 text-secondary-foreground">{{ __('public.home.seller_body') }}</p>
                <div class="mt-6"><x-button :href="route('about').'#buka-toko'" variant="outline">{{ __('public.home.seller_cta') }}</x-button></div>
            </div>
        </div>
    </section>
@endsection
