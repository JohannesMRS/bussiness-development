@extends('layouts.public')

@section('content')
    {{-- Street Poster hero (docs/design-system/design.md, layout.md): Lime stage, giant condensed lettering behind one cut-out model, CTA lower-left.
         The h1 reads in full; the outline word is a decorative echo. The model stands on the Asphalt value strip below. --}}
    <section data-hero class="relative isolate overflow-hidden bg-lime text-asphalt lg:min-h-[min(calc(100svh-8.5rem),52rem)]" aria-labelledby="hero-title">
        <div class="relative h-[30rem] sm:h-[38rem] lg:absolute lg:inset-0 lg:h-auto" data-hero-stage>
            <div class="absolute inset-0 z-0" data-parallax data-parallax-x="-5">
                <h1 id="hero-title" class="hero-rise font-display absolute -start-[1.5vw] top-4 whitespace-nowrap text-[clamp(3.5rem,11vw,9.5rem)] leading-none lg:top-6">{{ __('public.home.title_a') }}<span class="sr-only"> {{ __('public.home.title_b') }}</span></h1>
            </div>
            <span aria-hidden="true" data-parallax data-parallax-x="5" style="--hero-delay: 120ms" class="hero-rise font-display text-outline absolute -end-[1.5vw] top-[9.5rem] z-0 whitespace-nowrap text-[clamp(5rem,18vw,18rem)] sm:top-[12rem] lg:top-auto lg:bottom-[22%]">
                {{ __('public.brand.name') }}
            </span>
            {{-- Auto-rotating cut-outs (docs/design-system/motion.md "Hero carousel"): slides move sideways, pause while the controls are hovered/focused or the tab is hidden; no pause button (user decision). Reduced-motion users get manual controls only. Without JS the first slide simply shows. --}}
            @php
                $slides = [
                    ['name' => 'model', 'widths' => [640, 960, 1280, 1600], 'fallback' => 960, 'ratio' => [960, 1553], 'alt' => __('public.home.hero_alt'), 'sizes' => '(min-width: 1024px) 34vw, 70vw',
                        'frame' => 'inset-x-0 bottom-0 top-[7rem] start-[8%] lg:start-[44%] lg:top-10 lg:w-[34%] lg:max-w-[34rem]'],
                    ['name' => 'casualmodel', 'widths' => [800, 1200, 1600], 'fallback' => 1200, 'ratio' => [1200, 800], 'alt' => __('public.home.interlude_alt'), 'sizes' => '(min-width: 1024px) 52vw, 92vw',
                        'frame' => 'inset-x-0 bottom-0 top-[9rem] start-[6%] lg:start-[36%] lg:top-[22%] lg:w-[52%] lg:max-w-[52rem]'],
                    ['name' => 'model2', 'widths' => [360, 547], 'fallback' => 548, 'ratio' => [547, 805], 'alt' => __('public.home.invite_alt'), 'sizes' => '(min-width: 1024px) 30vw, 60vw',
                        'frame' => 'inset-x-0 bottom-0 top-[7rem] start-[14%] lg:start-[46%] lg:top-10 lg:w-[30%] lg:max-w-[30rem]'],
                ];
            @endphp
            <div data-carousel role="group" aria-roledescription="carousel" aria-label="{{ __('public.home.carousel_label') }}" class="absolute inset-0 z-10 overflow-hidden">
                @foreach ($slides as $slide)
                    <div data-slide role="group" aria-roledescription="slide" aria-label="{{ __('public.home.slide_of', ['n' => $loop->iteration, 'total' => count($slides)]) }}" class="absolute inset-0" style="--offset: {{ $loop->index }}">
                        <div class="absolute z-10 {{ $slide['frame'] }}" data-hero-model data-parallax data-parallax-y="-3">
                            <div class="hero-fade h-full" style="--hero-delay: 240ms">
                                @include('partials.home.campaign-picture', ['name' => $slide['name'], 'widths' => $slide['widths'], 'fallback' => $slide['fallback'], 'ratio' => $slide['ratio'], 'fit' => 'object-contain', 'position' => '50% 100%', 'alt' => $slide['alt'], 'sizes' => $slide['sizes'], 'priority' => $loop->first])
                            </div>
                        </div>
                    </div>
                @endforeach
                <div data-carousel-controls hidden class="absolute bottom-4 end-4 z-30 flex items-center gap-1 sm:bottom-6 sm:end-6">
                    <span data-carousel-count aria-hidden="true" class="me-2 bg-asphalt px-2 py-1 text-xs font-bold tabular-nums text-lime">1 / {{ count($slides) }}</span>
                    <x-button size="icon" variant="stage" data-carousel-prev aria-label="{{ __('public.home.carousel_prev') }}"><x-icon name="chevron-left" /></x-button>
                    <x-button size="icon" variant="stage" data-carousel-next aria-label="{{ __('public.home.carousel_next') }}"><x-icon name="chevron-right" /></x-button>
                </div>
            </div>
        </div>

        <div class="page-container relative z-20 pb-8 pt-6 lg:absolute lg:inset-x-0 lg:bottom-0 lg:pb-14 lg:pt-0">
            <div class="max-w-[17rem] sm:max-w-sm lg:max-w-[17rem] xl:max-w-sm">
                <p class="text-lg font-bold leading-6">{{ __('public.home.intro') }}</p>
                <p class="mt-2 text-base leading-6">{{ __('public.home.lead') }}</p>
                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2">
                    <x-button :href="route('catalog.index')" variant="stage" size="lg">{{ __('public.home.cta') }}<x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                    <a href="{{ route('about') }}#cara-belanja" class="inline-flex min-h-11 items-center text-sm font-semibold underline underline-offset-4">{{ __('public.home.how_cta') }}</a>
                </div>
                @if ($productCount > 0)
                    <p data-stat class="mt-5 text-sm font-medium">{{ __('public.home.stats_line', [
                        'products' => trans_choice('public.home.stats_products', $productCount, ['count' => $productCount]),
                        'stores' => trans_choice('public.home.stats_stores', $storeCount, ['count' => $storeCount]),
                    ]) }}</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Value strip: Asphalt floor under the model. Four honest facts, static. --}}
    <div data-value-strip class="frame bg-background text-foreground">
        <ul class="page-container grid grid-cols-2 gap-x-6 gap-y-4 py-5 lg:grid-cols-4" aria-label="{{ __('public.home.trust_label') }}">
            @foreach (['payment' => 'shield-check', 'shipping' => 'truck', 'tracking' => 'package', 'stores' => 'store'] as $key => $icon)
                <li class="flex items-start gap-3">
                    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 text-primary" />
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">{{ __('public.home.trust_'.$key.'_title') }}</span>
                        <span class="block text-sm text-muted-foreground">{{ __('public.home.trust_'.$key.'_body') }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Category doors: asymmetric 7/5 panels, hard edges; the name sits on a solid block so any seller photo stays readable. --}}
    <section data-category-doors class="page-container pt-16 sm:pt-24" aria-labelledby="categories-title">
        <x-section-heading id="categories-title" :title="__('public.home.categories_heading')" />
        <div data-reveal class="mt-6 grid gap-4 md:grid-cols-12 md:items-end">
            @foreach ($categoryEntries as $entry)
                <div class="relative isolate {{ $loop->first ? 'md:col-span-7' : 'md:col-span-5' }}">
                    @if ($loop->first)
                        <div aria-hidden="true" data-door-block class="absolute inset-0 -z-10 hidden translate-x-3 translate-y-3 bg-lime md:block"></div>
                    @endif
                <a href="{{ $entry['url'] }}" class="group relative block bg-muted">
                    <img src="{{ $entry['image'] }}" alt="" width="800" height="1000" loading="lazy" decoding="async" class="w-full object-cover {{ $loop->first ? 'aspect-[4/5] md:aspect-[5/6]' : 'aspect-[4/5] md:aspect-[4/5]' }}">
                    <span class="absolute bottom-0 start-0 flex max-w-full flex-col gap-1 bg-background px-5 py-4 text-foreground">
                        <span class="font-display text-[clamp(2.5rem,6vw,5rem)]">{{ $entry['label'] }}</span>
                        <span class="inline-flex items-center gap-1 text-sm font-semibold group-hover:underline">{{ __('public.home.category_cta', ['name' => $entry['label']]) }}<x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </span>
                </a>
                </div>
            @endforeach
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="new-title">
        <x-section-heading id="new-title" :title="__('public.home.new_heading')" :href="route('catalog.index', ['sort' => 'newest'])" :link-label="__('public.common.view_all')" />
        @include('partials.home.product-grid', ['products' => $newProducts])
    </section>

    {{-- Campaign interlude on the Warm White floor with the hooded model2 cut-out. No voucher advertising: an account invite for guests, else the stores. --}}
    <section data-interlude class="page-container pt-24 sm:pt-32" aria-labelledby="campaign-title">
        {{-- Editorial: heavy rule, oversized heading on the left, a collage of real product photos pushed off-centre to the right. --}}
        <div data-editorial-rule class="border-t-[6px] border-foreground"></div>
        <div class="grid gap-y-12 pt-6 lg:grid-cols-12 lg:gap-x-8">
            <div class="flex flex-col lg:col-span-7">
                @php($invite = auth()->guest() ? 'register' : 'stores')
                <h2 id="campaign-title" class="font-display text-[clamp(3rem,8vw,7rem)] leading-[0.85] text-foreground">{{ __('public.home.'.$invite.'_title') }}</h2>
                <p class="mt-6 max-w-md text-lg leading-8 text-muted-foreground">{{ __('public.home.'.$invite.'_body') }}</p>
                <div class="mt-10"><x-button :href="$invite === 'register' ? route('register') : route('sellers.index')" size="lg">{{ __('public.home.'.$invite.'_cta') }}<x-icon name="arrow-right" class="h-4 w-4" /></x-button></div>
            </div>
            {{-- Collage of real catalogue photos: three newest products, stacked off-axis. Each tile links to its product. --}}
            @php($collage = $newProducts->take(3)->values())
            @if ($collage->isNotEmpty())
                <ul data-collage class="relative isolate mx-auto aspect-[4/5] w-full max-w-sm lg:col-span-5 lg:col-start-8 lg:max-w-none" role="list">
                    @foreach ($collage as $i => $product)
                        @php($place = ['start-0 top-0 w-[62%] -rotate-3', 'end-0 top-[14%] w-[52%] rotate-2', 'bottom-0 start-[20%] w-[48%] -rotate-1'][$i])
                        <li data-collage-item class="absolute {{ $place }} border-2 border-foreground bg-muted transition-transform duration-200 hover:z-10 hover:rotate-0 focus-within:z-10 focus-within:rotate-0 motion-reduce:transition-none">
                            <a href="{{ route('products.show', $product) }}" class="block aspect-[4/5] overflow-hidden focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">
                                <img src="{{ $product->cover_image_url }}" alt="{{ $product->title }}" width="320" height="400" loading="lazy" decoding="async" class="h-full w-full object-cover">
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Asphalt band: the same frame as header and footer, so the page alternates Lime / cream / Asphalt. --}}
    <section data-band="asphalt" class="frame mt-16 bg-background pb-16 pt-12 text-foreground sm:mt-24 sm:pb-24 sm:pt-16" aria-labelledby="best-title">
        <div class="page-container">
            <x-section-heading id="best-title" class="[&_h2]:text-primary" :title="__('public.home.best_heading')" :href="route('catalog.index')" :link-label="__('public.common.view_all')" />
            @php($ranked = $bestSellers->take(4)->values())
            @if ($ranked->isEmpty())
                <x-empty-state class="mt-6" :title="__('public.common.empty_products_title')" :description="__('public.common.empty_products_body')" />
            @else
                {{-- Editorial ranking: the No. 1 pick large on the left, the rest as a ruled list with oversized rank numbers, off-centre on the right. --}}
                <div data-reveal class="mt-10 grid gap-y-12 lg:grid-cols-12 lg:gap-x-8">
                    <div data-best-lead class="grid grid-cols-[auto_1fr] items-start gap-x-5 lg:col-span-6">
                        <span class="font-display text-[clamp(3.5rem,7vw,6rem)] leading-[0.8] tabular-nums text-primary" aria-hidden="true">01</span>
                        <x-product-card :product="$ranked->first()" media-aspect="aspect-[4/5]" />
                    </div>
                    @if ($ranked->count() > 1)
                        <ol class="self-start lg:col-span-5 lg:col-start-8" start="2">
                            @foreach ($ranked->slice(1) as $index => $product)
                                @php($seller = $product->seller->bussiness_name ?: $product->seller->name)
                                <li data-best-rank class="group relative grid grid-cols-[auto_7rem_1fr] items-center gap-x-5 border-b-2 border-foreground py-6 first:pt-0 sm:grid-cols-[auto_8.5rem_1fr]">
                                    <span class="font-display text-[clamp(2.75rem,5vw,4.5rem)] leading-none tabular-nums text-foreground" aria-hidden="true">0{{ $index + 1 }}</span>
                                    <div class="aspect-[4/5] overflow-hidden bg-muted">
                                        <img src="{{ $product->cover_image_url }}" alt="" width="160" height="200" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs text-muted-foreground">{{ $product->brand?->name ?? $seller }}</p>
                                        <h3 class="mt-1 font-heading text-xl font-bold leading-tight text-foreground sm:text-2xl">
                                            <a href="{{ route('products.show', $product) }}" class="underline-offset-4 after:absolute after:inset-0 group-hover:underline">{{ $product->title }}</a>
                                        </h3>
                                        <x-price :amount="$product->price" :compare="$product->compare_at_price" class="mt-2 text-base font-semibold tabular-nums" />
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <section class="page-container pt-16 sm:pt-24" aria-labelledby="story-title">
        <div class="grid gap-10 border-t-[6px] border-foreground pt-12 md:grid-cols-2">
            <div>
                <h2 id="story-title" class="font-display text-[clamp(2.25rem,5vw,4rem)] leading-[1.05]"><span class="bg-lime px-2 text-asphalt [box-decoration-break:clone]">{{ __('public.home.story_heading') }}</span></h2>
                <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('public.home.story_body') }}</p>
            </div>
            <div data-seller-block class="bg-lime p-6 text-asphalt sm:p-8">
                <h2 class="font-display text-[clamp(2rem,4vw,3rem)]">{{ __('public.home.seller_heading') }}</h2>
                <p class="mt-3 leading-7">{{ __('public.home.seller_body') }}</p>
                <div class="mt-6"><x-button :href="route('about').'#buka-toko'" variant="stage">{{ __('public.home.seller_cta') }}</x-button></div>
            </div>
        </div>
    </section>
@endsection
