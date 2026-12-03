@props(['title', 'actions' => null])
{{-- Shared frame of the customer account pages: page heading, account tabs and flash messages. --}}
@php
    $tabs = [
        ['route' => 'account.orders.index', 'match' => 'account.orders.*', 'label' => __('shop.account.orders')],
        ['route' => 'account.addresses.index', 'match' => 'account.addresses.*', 'label' => __('shop.account.addresses')],
        ['route' => 'account.wishlist.index', 'match' => 'account.wishlist.*', 'label' => __('shop.account.wishlist')],
        ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => __('shop.account.profile')],
    ];
@endphp
<div class="page-container py-8 sm:py-12">
    <nav aria-label="{{ __('shop.account.nav_label') }}" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <ul class="flex min-w-max gap-6 border-b border-border text-sm">
            @foreach ($tabs as $tab)
                @php($active = request()->routeIs($tab['match']))
                <li>
                    <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
                        @class(['inline-flex min-h-11 items-center border-b-2 font-medium transition-colors', 'border-foreground text-foreground' => $active, 'border-transparent text-muted-foreground hover:text-foreground' => ! $active])>{{ $tab['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
    <header class="mt-8 flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ $title }}</h1>
        {{ $actions }}
    </header>
    @if (session('status'))
        <p class="mt-6 rounded-md border border-border bg-card px-4 py-3 text-sm text-foreground" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul class="mt-6 space-y-1 rounded-md border border-destructive/40 bg-destructive/5 px-4 py-3 text-sm text-foreground" role="alert">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <div class="mt-8">{{ $slot }}</div>
</div>
