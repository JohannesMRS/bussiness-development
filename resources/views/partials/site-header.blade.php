{{-- Storefront header. Data from App\View\Composers\StorefrontComposer: $showCart, $cartCount, $navCategories. --}}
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

<header class="sticky top-0 z-40 border-b border-border bg-background text-foreground"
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

        <a href="{{ route('home') }}" class="font-display text-2xl text-foreground lg:text-3xl">KLASO</a>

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
                @php($chatUnread = $user->hasVerifiedEmail() ? $user->unreadChatCount() : 0)
                <x-button size="icon" variant="ghost" :href="route('account.messages.index')" class="relative hidden sm:inline-flex"
                    aria-label="{{ __('shop.chat.title') }}{{ $chatUnread ? ', '.trans_choice('shop.chat.unread_label', $chatUnread, ['count' => $chatUnread]) : '' }}">
                    <x-icon name="message" />
                    @if ($chatUnread)
                        <span data-chat-unread aria-hidden="true" class="absolute -end-0.5 -top-0.5 min-w-5 bg-lime px-1 text-center text-[0.6875rem] font-bold leading-5 tabular-nums text-asphalt">{{ $chatUnread > 9 ? '9+' : $chatUnread }}</span>
                    @endif
                </x-button>
            @endif

            @if ($user)
                {{-- Desktop account menu: account page, profile and logout (the mobile drawer has its own copy below). --}}
                <div class="relative hidden sm:block" data-account-menu x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <x-button size="icon" variant="ghost" type="button" aria-label="{{ __('public.nav.account') }}" aria-haspopup="menu" x-bind:aria-expanded="open.toString()" aria-expanded="false" @click="open = ! open"><x-icon name="user" /></x-button>
                    <div x-show="open" x-cloak style="display: none;" role="menu" class="absolute end-0 z-50 mt-2 w-52 rounded-md border border-border bg-popover py-1 text-popover-foreground shadow-popover">
                        <p class="truncate px-4 py-2 text-xs text-muted-foreground">{{ $user->name }}</p>
                        <a role="menuitem" href="{{ route($user->accountRoute()) }}" class="flex min-h-11 items-center px-4 text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent">{{ __('public.nav.account') }}</a>
                        <a role="menuitem" href="{{ route('profile.edit') }}" class="flex min-h-11 items-center px-4 text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent">{{ __('shop.account.profile') }}</a>
                        @if ($user->role === \App\Models\User::ROLE_CUSTOMER && $user->isApprovedSeller())
                            <a role="menuitem" href="{{ route('filament.seller.pages.dashboard') }}" class="flex min-h-11 items-center px-4 text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent">{{ __('public.nav.seller_panel') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="flex min-h-11 w-full items-center px-4 text-start text-sm text-destructive transition-colors hover:bg-destructive/10 focus-visible:bg-destructive/10">{{ __('public.nav.logout') }}</button>
                        </form>
                    </div>
                </div>
            @else
    <x-button size="icon" variant="ghost" :href="$user ? route($user->accountRoute()) : route('login')" class="hidden sm:inline-flex" aria-label="{{ $user ? __('public.nav.account') : __('public.nav.login') }}"><x-icon name="user" /></x-button>
            @endif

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
                <span class="font-display text-2xl">KLASO</span>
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
                        <x-responsive-nav-link :href="route('account.messages.index')">{{ __('shop.chat.title') }}</x-responsive-nav-link>
                    @endif
                    @if ($user->role === \App\Models\User::ROLE_CUSTOMER && $user->isApprovedSeller())
                        <x-responsive-nav-link :href="route('filament.seller.pages.dashboard')">{{ __('public.nav.seller_panel') }}</x-responsive-nav-link>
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
