{{-- Dashboard navigation (seller, admin and the customer profile page). Every item is a text link; the active one has aria-current and an underline. --}}
@php
    $user = Auth::user();
    $items = match ($user->role) {
        'admin' => [
            ['admin.index', 'admin.index', 'Dashboard'],
            ['admin.product.index', 'admin.product.*', 'Produk'],
            ['admin.seller.index', 'admin.seller.*', 'Seller'],
            ['admin.orders.index', 'admin.orders.*', 'Pesanan'],
            ['admin.payouts.index', 'admin.payouts.*', 'Pencairan'],
            ['admin.payment-events.index', 'admin.payment-events.*', 'Jejak bayar'],
            ['admin.vouchers.index', 'admin.vouchers.*', 'Voucher'],
            ['admin.categories.index', 'admin.categories.*', 'Kategori'],
            ['admin.brands.index', 'admin.brands.*', 'Brand'],
            ['admin.reviews.index', 'admin.reviews.*', 'Ulasan'],
            ['admin.settings.edit', 'admin.settings.*', 'Pengaturan'],
        ],
        'seller' => [
            ['seller.index', 'seller.index', 'Dashboard'],
            ['seller.product.index', 'seller.product.*', 'Produk saya'],
            ['seller.orders.index', 'seller.orders.*', 'Pesanan'],
            ['seller.balance.index', 'seller.balance.*', 'Saldo'],
        ],
        default => [
            ['account.orders.index', 'account.orders.*', __('shop.account.orders')],
            ['account.addresses.index', 'account.addresses.*', __('shop.account.addresses')],
            ['account.wishlist.index', 'account.wishlist.*', __('shop.account.wishlist')],
            ['profile.edit', 'profile.*', __('shop.account.profile')],
        ],
    };
    $roleLabel = ['admin' => 'Admin', 'seller' => 'Seller'][$user->role] ?? null;
@endphp
<nav class="sticky top-0 z-30 border-b border-border bg-card/95 backdrop-blur" aria-label="Navigasi dashboard">
    <div class="page-container flex min-h-16 items-center justify-between gap-4">
        <a href="{{ route($user->homeRoute()) }}" class="inline-flex min-h-11 items-center gap-3">
            <x-application-logo class="text-lg" />
            @if ($roleLabel)<x-badge variant="neutral">{{ $roleLabel }}</x-badge>@endif
        </a>

        <div class="flex items-center gap-1">
            <x-theme-toggle :label="__('public.theme.toggle')" />
            <a href="{{ route('home') }}" class="hidden min-h-11 items-center px-3 text-sm font-medium text-muted-foreground hover:text-foreground sm:inline-flex">Lihat toko</a>
            <x-dropdown align="right" width="w-56">
                <x-slot name="trigger">
                    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-medium text-foreground hover:bg-muted">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-muted font-heading text-xs font-bold text-foreground" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                        <span class="hidden max-w-36 truncate sm:inline">{{ $user->name }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4" />
                    </button>
                </x-slot>
                <x-slot name="content">
                    <p class="truncate px-4 py-2 text-xs text-muted-foreground">{{ $user->email }}</p>
                    <x-dropdown-link :href="route('profile.edit')">{{ $user->role === 'seller' ? 'Profil usaha & akun' : __('shop.account.profile') }}</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center px-4 text-start text-sm text-destructive transition-colors duration-150 hover:bg-accent focus-visible:bg-accent">{{ __('shop.auth.logout') }}</button>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>

    <div class="page-container">
        <ul class="-mb-px flex gap-6 overflow-x-auto text-sm [scrollbar-width:none]">
            @foreach ($items as [$route, $pattern, $label])
                @php($active = request()->routeIs($pattern))
                <li class="shrink-0">
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                        @class(['inline-flex min-h-11 items-center border-b-2 font-medium transition-colors', 'border-foreground text-foreground' => $active, 'border-transparent text-muted-foreground hover:text-foreground' => ! $active])>{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</nav>
