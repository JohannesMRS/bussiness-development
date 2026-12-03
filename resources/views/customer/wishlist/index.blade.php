@extends('layouts.public')

@section('title', 'Wishlist | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        @include('customer.partials.account-nav')
        <h1 class="font-display text-3xl font-bold text-ink">Wishlist</h1>
        @if (session('status'))<p class="text-sm text-ink">{{ session('status') }}</p>@endif
        @if ($products->isEmpty())
            <x-empty-state title="Wishlist masih kosong" description="Simpan produk dari halaman produk untuk dilihat lagi nanti." :action="'Lihat katalog'" :href="route('catalog.index')" />
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <div class="space-y-2">
                        <x-product-card :product="$product" />
                        <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}">@csrf<button class="text-sm underline">Hapus dari wishlist</button></form>
                    </div>
                @endforeach
            </div>
            {{ $products->links() }}
        @endif
    </section>
@endsection
