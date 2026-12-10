@extends('layouts.public')

@section('title', __('public.nav.about'))
@section('meta_description', __('public.about.lead'))

@section('content')
    <section class="page-container grid gap-10 pt-12 sm:pt-16 lg:grid-cols-[1.2fr_1fr] lg:items-end" aria-labelledby="about-title">
        <div>
            <h1 id="about-title" class="hero-rise font-display text-[clamp(3.5rem,10vw,8rem)] text-foreground">{{ __('public.about.title') }}</h1>
            <p class="mt-6 max-w-xl text-lg leading-8 text-muted-foreground">{{ __('public.about.lead') }}</p>
        </div>
        <div class="relative mx-auto aspect-[4/5] w-full max-w-md overflow-hidden border-b border-foreground px-6 pt-6 lg:max-w-none">
            @include('partials.home.campaign-picture', ['name' => 'model', 'widths' => [640, 960, 1280, 1600], 'fallback' => 960, 'ratio' => [960, 1553], 'fit' => 'object-contain', 'position' => '50% 100%', 'alt' => __('public.home.hero_alt'), 'sizes' => '(min-width: 1024px) 40vw, 90vw'])
        </div>
    </section>

    {{-- Editorial brutalism below the hero: heavy black rules between sections, an off-centre 12-column grid, oversized type, almost no cards. --}}
    <section id="cara-belanja" class="page-container scroll-mt-24 pt-24 sm:pt-32" aria-labelledby="how-title">
        <div class="grid gap-y-10 lg:grid-cols-12 lg:gap-x-8">
            <div class="lg:col-span-4">
                <div class="lg:sticky lg:top-28">
                    <x-section-heading id="how-title" data-editorial-rule class="[&_h2]:text-[clamp(3rem,8vw,7rem)] [&_h2]:leading-[0.85]" :title="__('public.about.how_title')" />
                </div>
            </div>
            <ol class="border-t-[6px] border-foreground pt-8 lg:col-span-7 lg:col-start-6 lg:border-t-0 lg:pt-0">
                @foreach ([1, 2, 3, 4] as $step)
                    <li data-how-step class="grid grid-cols-[auto_1fr] items-baseline gap-x-6 border-b-2 border-foreground py-8 first:pt-0 sm:gap-x-10 {{ $step % 2 === 0 ? 'sm:ps-16' : '' }}">
                        <span class="font-display text-[clamp(4rem,10vw,8rem)] leading-[0.8] tabular-nums text-foreground" aria-hidden="true">0{{ $step }}</span>
                        <div>
                            <h3 class="font-display text-[clamp(1.75rem,3.5vw,2.75rem)] leading-[0.95] text-foreground">{{ __('public.about.how_'.$step.'_title') }}</h3>
                            <p class="mt-3 max-w-sm leading-7 text-muted-foreground">{{ __('public.about.how_'.$step.'_body') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="retur" class="page-container scroll-mt-24 pt-24 sm:pt-32" aria-labelledby="return-title">
        <div data-editorial-rule class="border-t-[6px] border-foreground"></div>
        <div class="grid gap-y-10 pt-6 lg:grid-cols-12 lg:gap-x-8">
            <div class="lg:col-span-6 lg:col-start-7 lg:row-start-1">
                <h2 id="return-title" class="font-display text-[clamp(3rem,8vw,7rem)] leading-[0.85] text-foreground">{{ __('public.about.return_title') }}</h2>
                <p class="mt-6 max-w-md text-xl font-semibold leading-8 text-foreground">{{ __('public.about.return_lead') }}</p>
            </div>
            <div class="grid gap-y-10 sm:grid-cols-2 sm:divide-x-2 sm:divide-foreground lg:col-span-6 lg:row-start-1 lg:self-end">
                <div data-return-yes class="sm:pe-8">
                    <h3 class="font-heading text-lg font-bold uppercase tracking-wide text-foreground">
                        {{ __('public.about.return_yes_title') }}
                    </h3>
                    <ul class="mt-5 grid gap-3">
                        @foreach ([1, 2, 3] as $item)
                            <li class="border-t border-border pt-3 leading-7 text-foreground">{{ __('public.about.return_yes_'.$item) }}</li>
                        @endforeach
                    </ul>
                </div>
                <div data-return-no class="sm:ps-8">
                    <h3 class="font-heading text-lg font-bold uppercase tracking-wide text-foreground">
                        {{ __('public.about.return_no_title') }}
                    </h3>
                    <ul class="mt-5 grid gap-3">
                        @foreach ([1, 2] as $item)
                            <li class="border-t border-border pt-3 leading-7 text-foreground">{{ __('public.about.return_no_'.$item) }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        <p data-return-tip class="mt-16 max-w-3xl text-[clamp(1.5rem,3vw,2.25rem)] font-bold leading-tight text-foreground lg:ms-[16.66%]">
            <span class="bg-lime px-1.5 text-asphalt [box-decoration-break:clone]">{{ __('public.about.return_tip') }}</span>
        </p>
    </section>

    <section id="buka-toko" class="scroll-mt-24 pt-24 sm:pt-32" aria-labelledby="store-title">
        <div class="bg-lime text-asphalt">
            <div class="page-container grid gap-y-10 py-16 sm:py-24 lg:grid-cols-12 lg:gap-x-8">
                <div class="lg:col-span-7">
                    <div data-editorial-rule class="mb-6 border-t-[6px] border-asphalt"></div>
                    <h2 id="store-title" class="font-display text-[clamp(3.5rem,10vw,9rem)] leading-[0.82]">{{ __('public.about.store_title') }}</h2>
                </div>
                <div class="lg:col-span-4 lg:col-start-9 lg:self-end">
                    <p class="text-lg font-semibold leading-8">{{ __('public.about.store_body') }}</p>
                    <ul class="mt-6 grid">
                        @foreach ([1, 2, 3] as $point)
                            <li class="flex gap-3 border-t-2 border-asphalt py-3 leading-7"><x-icon name="check" class="mt-1 h-5 w-5 shrink-0" />{{ __('public.about.store_point_'.$point) }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                        <x-button :href="route('register.seller')" variant="stage" size="lg">{{ __('public.about.store_register') }}</x-button>
                        @if ($adminWhatsappUrl)
                            <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm font-semibold text-asphalt underline underline-offset-4 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-asphalt focus-visible:ring-offset-2 focus-visible:ring-offset-lime">{{ __('public.about.store_ask') }}</a>
                        @endif
                    </div>
                    @if ($adminWhatsappUrl && $isDemoContact)
                        <p class="mt-3 text-sm">{{ __('public.common.demo_warning') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
