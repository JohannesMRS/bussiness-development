@extends('layouts.public')

@section('title', __('shop.account.wishlist_title'))

@section('content')
    <x-account-shell :title="__('shop.account.wishlist_title')">
        @if ($products->isEmpty())
            <x-empty-state :title="__('shop.account.wishlist_empty_title')" :description="__('shop.account.wishlist_empty_body')" :action="__('shop.account.browse')" :href="route('catalog.index')" />
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <div class="flex flex-col gap-2">
                        <x-product-card :product="$product" />
                        <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" class="min-h-11 px-0" aria-label="{{ __('shop.account.wishlist_remove') }}: {{ $product->title }}">
                                <x-icon name="heart" class="h-4 w-4 fill-current" />
                                {{ __('shop.account.wishlist_remove') }}
                            </x-button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-10">{{ $products->links() }}</div>
        @endif
    </x-account-shell>
@endsection
