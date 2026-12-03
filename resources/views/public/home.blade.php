@extends('layouts.public')

@section('content')
    {{-- Hero, option A: deep-green panel with the campaign line, photo beside it (stacked on mobile, photo first). --}}
    <section class="grid lg:min-h-[calc(100dvh-72px)] lg:grid-cols-2" aria-labelledby="hero-title">
        <div class="order-first aspect-[4/5] overflow-hidden bg-muted lg:order-last lg:aspect-auto">
            @include('partials.home.campaign-picture', ['position' => '60% 30%', 'alt' => __('public.home.hero_alt'), 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'priority' => true])
        </div>
        <div class="flex flex-col justify-end bg-deep px-4 py-12 text-white sm:px-8 lg:px-12 lg:py-16 xl:px-16">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/80">{{ __('public.home.eyebrow') }}</p>
            <h1 id="hero-title" class="mt-4 break-words font-heading text-[clamp(3.25rem,9vw,8rem)] font-extrabold uppercase leading-[0.88] tracking-tight">{{ __('public.home.title') }}</h1>
            <p class="mt-6 max-w-md text-base leading-7 text-white/85 sm:text-lg">{{ __('public.home.lead') }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button :href="route('catalog.index')" variant="inverse" size="lg">{{ __('public.home.cta') }}<x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                <a href="{{ route('about') }}#cara-belanja" class="inline-flex min-h-12 items-center px-2 text-base font-semibold text-white underline-offset-4 hover:underline">{{ __('public.home.how_cta') }}</a>
            </div>
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-20" aria-labelledby="categories-title">
        <x-section-heading id="categories-title" :title="__('public.home.categories_heading')" />
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($categoryEntries as $entry)
                <a href="{{ $entry['url'] }}" class="group relative block overflow-hidden rounded-md bg-muted">
                    <img src="{{ $entry['image'] }}" alt="" width="800" height="1000" loading="lazy" decoding="async" class="aspect-[4/5] w-full object-cover sm:aspect-[4/3]">
                    <span class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-3 bg-background px-4 py-4 sm:px-5">
                        <span class="font-heading text-2xl font-bold uppercase tracking-tight text-foreground">{{ $entry['label'] }}</span>
                        <span class="inline-flex items-center gap-1 text-sm font-semibold text-foreground group-hover:underline">{{ __('public.home.shop_category', ['name' => $entry['label']]) }}<x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-20" aria-labelledby="new-title">
        <x-section-heading id="new-title" :title="__('public.home.new_heading')" :href="route('catalog.index', ['sort' => 'newest'])" :link-label="__('public.common.view_all')" />
        @include('partials.home.product-grid', ['products' => $newProducts])
    </section>

    {{-- Second campaign moment: same photo, a different crop, text on a solid panel. --}}
    <section class="page-container pt-16 sm:pt-24" aria-labelledby="campaign-title">
        <div class="grid overflow-hidden rounded-md md:grid-cols-[1.1fr_1fr]">
            <div class="flex flex-col justify-center bg-forest px-6 py-10 text-white sm:px-10 lg:px-14">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/80">{{ __('public.home.campaign_eyebrow') }}</p>
                <h2 id="campaign-title" class="mt-3 font-heading text-[clamp(2.25rem,5vw,4rem)] font-extrabold uppercase leading-[0.95] tracking-tight">{{ __('public.home.campaign_title') }}</h2>
                <p class="mt-4 max-w-md leading-7 text-white/85">{{ __('public.home.campaign_body') }}</p>
                <div class="mt-7"><x-button :href="$categoryEntries['hoodies']['url']" variant="inverse">{{ __('public.home.campaign_cta') }}</x-button></div>
            </div>
            <div class="aspect-[4/3] bg-muted md:aspect-auto md:min-h-[28rem]">
                @include('partials.home.campaign-picture', ['position' => '50% 15%', 'alt' => '', 'sizes' => '(min-width: 768px) 45vw, 100vw'])
            </div>
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-20" aria-labelledby="best-title">
        <x-section-heading id="best-title" :title="__('public.home.best_heading')" :href="route('catalog.index')" :link-label="__('public.common.view_all')" />
        @include('partials.home.product-grid', ['products' => $bestSellers])
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="story-title">
        <div class="grid gap-10 border-t border-border pt-12 md:grid-cols-2">
            <div>
                <h2 id="story-title" class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ __('public.home.story_heading') }}</h2>
                <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('public.home.story_body') }}</p>
            </div>
            <div class="rounded-md bg-secondary p-6 sm:p-8">
                <h2 class="text-2xl font-bold text-secondary-foreground">{{ __('public.home.seller_heading') }}</h2>
                <p class="mt-3 leading-7 text-secondary-foreground">{{ __('public.home.seller_body') }}</p>
                <div class="mt-6"><x-button :href="route('about').'#buka-toko'" variant="outline">{{ __('public.home.seller_cta') }}</x-button></div>
            </div>
        </div>
    </section>
@endsection
