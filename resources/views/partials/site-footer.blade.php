<footer class="frame mt-24 bg-background text-foreground">
    <div class="page-container grid gap-10 py-14 md:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div>
            <a href="{{ route('home') }}" class="font-display text-4xl">URBANRA</a>
            <p class="mt-4 max-w-xs text-sm leading-6 text-muted-foreground">{{ __('public.footer.tagline') }}</p>
        </div>
        @foreach ([
            __('public.footer.shop') => [
                [__('public.nav.catalog'), route('catalog.index')],
                [__('public.nav.sneakers'), $navCategories['sneakers']],
                [__('public.nav.hoodies'), $navCategories['hoodies']],
                [__('public.nav.sellers'), route('sellers.index')],
            ],
            __('public.footer.help') => array_values(array_filter([
                [__('public.footer.how_it_works'), route('about').'#cara-belanja'],
                $showCart ? [__('public.footer.orders'), route('account.orders.index')] : null,
                $showCart ? [__('public.nav.cart'), route('cart.index')] : null,
            ])),
            __('public.footer.company') => [
                [__('public.nav.about'), route('about')],
                [__('public.footer.open_store'), route('about').'#buka-toko'],
            ],
        ] as $heading => $links)
            <div>
                <h2 class="font-sans text-sm font-semibold text-foreground">{{ $heading }}</h2>
                <ul class="mt-4 grid gap-1 text-sm">
                    @foreach ($links as [$label, $href])
                        <li><a href="{{ $href }}" class="inline-flex min-h-11 items-center text-foreground underline-offset-4 hover:text-foreground hover:underline sm:min-h-9">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    <div class="border-t border-border">
        <div class="page-container flex flex-wrap items-center justify-between gap-3 py-5 text-xs text-muted-foreground">
            <p>© {{ date('Y') }} {{ __('public.footer.copyright') }}</p>
            <form method="POST" action="{{ route('locale.switch') }}" class="flex items-center gap-2">
                @csrf
                <span>{{ __('public.footer.language') }}:</span>
                @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif class="inline-flex min-h-11 items-center px-1 underline-offset-4 hover:underline {{ app()->getLocale() === $code ? 'font-semibold text-foreground underline' : '' }}">{{ $label }}</button>
                @endforeach
            </form>
        </div>
    </div>
    <div data-footer-wordmark aria-hidden="true" class="select-none overflow-hidden border-t border-border">
        <p class="font-display -mb-[0.16em] whitespace-nowrap text-center text-[clamp(4rem,22vw,20rem)] text-card">URBANRA</p>
    </div>
</footer>
