@extends('layouts.public')

@section('title', __('shop.cart.title'))

@section('content')
    <div class="page-container py-8 sm:py-12">
        <header data-page-banner="count" class="border-b border-border pb-6">
            <h1 class="font-display flex items-center gap-4 text-[clamp(2.75rem,7vw,5rem)]">{{ __('shop.cart.title') }}<span data-cart-count aria-hidden="true" class="bg-lime px-3 py-1 text-[0.5em] leading-none text-asphalt">{{ $items->sum('quantity') }}</span></h1>
            <p class="mt-2 text-sm text-muted-foreground">{{ trans_choice('shop.cart.count', $items->sum('quantity'), ['count' => $items->sum('quantity')]) }}</p>
        </header>

        @if (session('status'))
            <p class="mt-6 rounded-md border border-border bg-card px-4 py-3 text-sm text-foreground" role="status">{{ session('status') }}</p>
        @endif
        @if ($notices !== [])
            <ul class="mt-6 space-y-1 rounded-md border border-destructive/40 bg-destructive/5 px-4 py-3 text-sm text-foreground" role="alert">
                @foreach ($notices as $notice)<li>{{ $notice }}</li>@endforeach
            </ul>
        @endif

        @if ($items->isEmpty())
            <x-empty-state class="mt-10" :title="__('shop.cart.empty_title')" :description="__('shop.cart.empty_body')" :action="__('shop.cart.browse')" :href="route('catalog.index')" />
        @else
            <div class="mt-2 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-14">
                <div>
                    @foreach ($items->groupBy(fn ($item) => $item->variant->product->user_id) as $sellerItems)
                        @php($seller = $sellerItems->first()->variant->product->seller)
                        <section class="border-b border-border pt-6" aria-labelledby="cart-store-{{ $seller->id }}">
                            <h2 id="cart-store-{{ $seller->id }}" class="font-sans text-sm font-semibold text-muted-foreground">{{ __('shop.cart.store', ['name' => $seller->bussiness_name ?: $seller->name]) }}</h2>
                            <ul class="divide-y divide-border">
                                @foreach ($sellerItems as $item)
                                    <x-cart-item :item="$item" />
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                    <a href="{{ route('catalog.index') }}" class="mt-6 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-foreground underline-offset-4 hover:underline">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                        {{ __('shop.cart.continue_shopping') }}
                    </a>
                </div>

                <div class="lg:pt-6">
                    <x-order-summary :items-total="$total" class="lg:sticky lg:top-24">
                        @guest
                            <x-button :href="route('login')" size="lg" class="w-full">{{ __('shop.cart.login_to_checkout') }}</x-button>
                        @else
                            <x-button :href="route('checkout.show')" size="lg" class="w-full">
                                {{ __('shop.cart.checkout') }}
                                <x-icon name="arrow-right" class="h-5 w-5" />
                            </x-button>
                        @endguest
                    </x-order-summary>
                </div>
            </div>
        @endif
    </div>
@endsection
