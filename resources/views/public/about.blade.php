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

    <section id="cara-belanja" class="page-container scroll-mt-24 pt-20 sm:pt-28" aria-labelledby="how-title">
        <h2 id="how-title" class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ __('public.about.how_title') }}</h2>
        <ol class="mt-8 grid gap-x-8 gap-y-10 border-t border-border pt-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([1, 2, 3, 4] as $step)
                <li>
                    <span class="font-heading text-sm font-bold tabular-nums text-muted-foreground" aria-hidden="true">0{{ $step }}</span>
                    <h3 class="mt-2 font-sans text-lg font-semibold text-foreground">{{ __('public.about.how_'.$step.'_title') }}</h3>
                    <p class="mt-2 leading-7 text-muted-foreground">{{ __('public.about.how_'.$step.'_body') }}</p>
                </li>
            @endforeach
        </ol>
        <div class="mt-10 max-w-3xl border-s-4 border-foreground ps-5">
            <h3 class="font-sans text-lg font-semibold text-foreground">{{ __('public.about.return_title') }}</h3>
            <p class="mt-2 leading-7 text-muted-foreground">{{ __('public.about.return_body') }}</p>
        </div>
    </section>

    <section id="buka-toko" class="page-container scroll-mt-24 pt-20 sm:pt-28" aria-labelledby="store-title">
        <div class="grid gap-8 bg-asphalt px-6 py-10 text-white sm:px-10 lg:grid-cols-[1fr_1fr] lg:items-center lg:px-14 lg:py-14">
            <div>
                <h2 id="store-title" class="font-heading text-3xl font-bold leading-tight tracking-tight sm:text-4xl">{{ __('public.about.store_title') }}</h2>
                <p class="mt-4 max-w-md leading-7 text-white/85">{{ __('public.about.store_body') }}</p>
            </div>
            <div>
                <ul class="grid gap-3">
                    @foreach ([1, 2, 3] as $point)
                        <li class="flex gap-3 leading-7 text-white/90"><x-icon name="check" class="mt-1 h-5 w-5 text-lime" />{{ __('public.about.store_point_'.$point) }}</li>
                    @endforeach
                </ul>
                <div class="mt-7">
                    @if ($adminWhatsappUrl)
                        <x-button :href="$adminWhatsappUrl" target="_blank" rel="noopener" variant="inverse">{{ __('public.about.contact_button') }}</x-button>
                        @if ($isDemoContact)
                            <p class="mt-3 text-sm text-white/80">{{ __('public.common.demo_warning') }}</p>
                        @endif
                    @else
                        <p class="text-sm text-white/80">{{ __('public.about.contact_missing') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
