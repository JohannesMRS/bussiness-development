{{-- Storefront header. Data from App\View\Composers\StorefrontComposer: $showCart, $cartCount, $navCategories, $announcement. --}}
@php
    $category = request()->routeIs('catalog.index') ? request()->query('category') : null;
    $navItems = [
        ['label' => __('public.nav.shop'), 'href' => route('catalog.index'), 'active' => (request()->routeIs('catalog.index') && ! in_array($category, ['sneakers', 'hoodie'], true)) || request()->routeIs('products.*')],
        ['label' => __('public.nav.sneakers'), 'href' => $navCategories['sneakers'], 'active' => $category === 'sneakers'],
        ['label' => __('public.nav.hoodies'), 'href' => $navCategories['hoodies'], 'active' => $category === 'hoodie'],
        ['label' => __('public.nav.about'), 'href' => route('about'), 'active' => request()->routeIs('about')],
    ];
    $user = auth()->user();
    $nextLocale = app()->getLocale() === 'id' ? 'en' : 'id';
@endphp
<a href="#main" class="sr-only z-50 rounded-md bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground focus:not-sr-only focus:fixed focus:start-4 focus:top-4">{{ __('public.nav.skip') }}</a>

<aside data-announcement aria-label="{{ __('public.announcement.label') }}" class="frame bg-background text-foreground">
    @php
        // Both sides are escaped first, so the voucher code can be highlighted (Lime on Asphalt) without opening an injection path.
        $announcementHtml = e(implode(' · ', $announcement));
        if ($announcementCode) {
            $announcementHtml = str_replace(e($announcementCode), '<strong data-announcement-code class="font-bold text-primary">'.e($announcementCode).'</strong>', $announcementHtml);
        }
    @endphp
    <p class="page-container py-2 text-center text-sm">{!! $announcementHtml !!}</p>
</aside>

<header class="frame sticky top-0 z-40 border-b border-border bg-background text-foreground"
    x-data="{
        open: false,
        toggle(value) { this.open = value; document.body.classList.toggle('overflow-hidden', value); if (value) { this.$nextTick(() => this.$refs.closeMenu.focus()); } else { this.$refs.openMenu.focus(); } },
        trap(event) {
            const items = [...this.$refs.drawer.querySelectorAll('a[href], button:not([disabled]), input, select')];
            const first = items[0], last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (! event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        },
    }"
    @keydown.escape.window="open && toggle(false)">
    <div class="page-container flex h-16 items-center gap-4 lg:h-[72px]">
        <x-button size="icon" variant="ghost" class="-ms-2 lg:hidden" x-ref="openMenu" @click="toggle(true)" aria-controls="mobile-menu" ::aria-expanded="open.toString()" aria-label="{{ __('public.nav.open_menu') }}">
            <x-icon name="menu" />
        </x-button>

        <a href="{{ route('home') }}" class="font-display text-2xl text-foreground lg:text-3xl">URBANRA</a>

        <nav aria-label="{{ __('public.nav.main') }}" class="ms-6 hidden h-full items-center gap-6 lg:flex">
            @foreach ($navItems as $item)
                <x-nav-link :href="$item['href']" :active="$item['active']" class="h-full">{{ $item['label'] }}</x-nav-link>
            @endforeach
        </nav>

        <div class="ms-auto flex items-center gap-1">
            <form method="GET" action="{{ route('catalog.index') }}" role="search" class="relative hidden xl:block">
                <label for="header-search" class="sr-only">{{ __('public.nav.search') }}</label>
                <x-icon name="search" class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input id="header-search" type="search" name="q" value="{{ request()->routeIs('catalog.index') ? request()->query('q') : '' }}" placeholder="{{ __('public.nav.search_placeholder') }}" class="form-control h-10 min-h-10 w-64 ps-9 text-sm">
            </form>
            <x-button size="icon" variant="ghost" :href="route('catalog.index')" class="xl:hidden" aria-label="{{ __('public.nav.search') }}"><x-icon name="search" /></x-button>

            @if ($user?->role === \App\Models\User::ROLE_CUSTOMER)
                <x-button size="icon" variant="ghost" :href="route('account.wishlist.index')" class="hidden sm:inline-flex" aria-label="{{ __('public.nav.wishlist') }}"><x-icon name="heart" /></x-button>
            @endif

            <x-button size="icon" variant="ghost" :href="$user ? route($user->accountRoute()) : route('login')" class="hidden sm:inline-flex" aria-label="{{ $user ? __('public.nav.account') : __('public.nav.login') }}"><x-icon name="user" /></x-button>

            @if ($showCart)
                <a href="{{ route('cart.index') }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-md text-foreground transition-colors duration-150 hover:bg-accent" aria-label="{{ $cartCount > 0 ? __('public.nav.cart_count', ['count' => $cartCount]) : __('public.nav.cart') }}">
                    <x-icon name="cart" />
                    @if ($cartCount > 0)
                        <span class="absolute end-1 top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[11px] font-bold tabular-nums text-primary-foreground" aria-hidden="true">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>
            @endif

            <div class="hidden items-center lg:flex">
                <x-theme-toggle />
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $nextLocale }}">
                    <x-button type="submit" variant="ghost" size="sm" class="min-h-11 uppercase" aria-label="{{ __('public.language.switch') }}">{{ $nextLocale }}</x-button>
                </form>
            </div>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('public.nav.main') }}" id="mobile-menu">
        <div class="absolute inset-0 bg-asphalt/60" x-show="open" x-transition.opacity.duration.200ms @click="toggle(false)" aria-hidden="true"></div>
        <div x-ref="drawer" @keydown.tab="trap($event)" x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
            class="relative flex h-full w-[min(22rem,88vw)] flex-col overflow-y-auto bg-background px-4 pb-6">
            <div class="flex h-16 items-center justify-between">
                <span class="font-display text-2xl">URBANRA</span>
                <x-button size="icon" variant="ghost" x-ref="closeMenu" @click="toggle(false)" aria-label="{{ __('public.nav.close_menu') }}"><x-icon name="close" /></x-button>
            </div>
            <form method="GET" action="{{ route('catalog.index') }}" role="search" class="relative mt-2">
                <label for="drawer-search" class="sr-only">{{ __('public.nav.search') }}</label>
                <x-icon name="search" class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input id="drawer-search" type="search" name="q" placeholder="{{ __('public.nav.search_placeholder') }}" class="form-control ps-9">
            </form>
            <nav aria-label="{{ __('public.nav.main') }}" class="mt-4 grid gap-1">
                @foreach ($navItems as $item)
                    <x-responsive-nav-link :href="$item['href']" :active="$item['active']">{{ $item['label'] }}</x-responsive-nav-link>
                @endforeach
                <x-responsive-nav-link :href="route('sellers.index')" :active="request()->routeIs('sellers.*')">{{ __('public.nav.sellers') }}</x-responsive-nav-link>
            </nav>
            <div class="mt-4 grid gap-1 border-t border-border pt-4">
                @if ($user)
                    <x-responsive-nav-link :href="route($user->accountRoute())">{{ __('public.nav.account') }}</x-responsive-nav-link>
                    @if ($user->role === \App\Models\User::ROLE_CUSTOMER)
                        <x-responsive-nav-link :href="route('account.wishlist.index')">{{ __('public.nav.wishlist') }}</x-responsive-nav-link>
                    @endif
                @else
                    <x-responsive-nav-link :href="route('login')">{{ __('public.nav.login') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('register')">{{ __('public.nav.register') }}</x-responsive-nav-link>
                @endif
            </div>
            <div class="mt-auto flex items-center justify-between border-t border-border pt-4">
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $nextLocale }}">
                    <x-button type="submit" variant="outline" size="sm" class="min-h-11">
                        <x-icon name="globe" class="h-4 w-4" />{{ $nextLocale === 'en' ? 'English' : 'Bahasa Indonesia' }}
                    </x-button>
                </form>
                <x-theme-toggle />
            </div>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <x-button type="submit" variant="ghost" class="w-full justify-start">{{ __('public.nav.logout') }}</x-button>
                </form>
            @endauth
        </div>
    </div>
</header>
