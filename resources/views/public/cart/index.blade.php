@extends('layouts.public')

@section('title', 'Keranjang | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        <h1 class="font-display text-3xl font-bold text-ink">Keranjang</h1>
        @if (session('status'))<p class="text-sm text-ink">{{ session('status') }}</p>@endif
        @foreach ($notices as $notice)<p class="text-sm text-rose-700 dark:text-rose-300">{{ $notice }}</p>@endforeach

        @if ($items->isEmpty())
            <x-empty-state title="Keranjang masih kosong" description="Pilih ukuran dan warna di halaman produk, lalu tambahkan ke keranjang." :action="'Lihat katalog'" :href="route('catalog.index')" />
        @else
            @foreach ($items->groupBy(fn ($item) => $item->variant->product->user_id) as $sellerItems)
                @php($seller = $sellerItems->first()->variant->product->seller)
                <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                    <h2 class="font-bold text-ink">{{ $seller->bussiness_name ?? $seller->name }}</h2>
                    <table class="mt-3 w-full text-left text-sm">
                        <thead><tr class="text-muted"><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($sellerItems as $item)
                                <tr class="border-t border-slate-200 dark:border-slate-700">
                                    <td class="py-2"><a class="font-semibold text-ink" href="{{ route('products.show', $item->variant->product) }}">{{ $item->variant->product->title }}</a><br><span class="text-xs text-muted">{{ $item->variant->size }} · {{ $item->variant->color }} · stok {{ $item->variant->stock }}</span></td>
                                    <td>Rp {{ number_format($item->unitPrice(), 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('cart.items.update', $item->id) }}" class="flex gap-1">
                                            @csrf @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ min($item->variant->stock, config('marketplace.max_quantity_per_item')) }}" class="form-control w-20">
                                            <button class="text-xs underline">Ubah</button>
                                        </form>
                                    </td>
                                    <td>Rp {{ number_format($item->lineTotal(), 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('cart.items.destroy', $item->id) }}">@csrf @method('DELETE')<button class="text-xs text-rose-700 underline">Hapus</button></form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-lg text-ink">Total produk: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong> <span class="text-sm text-muted">(belum termasuk ongkir)</span></p>
                @guest
                    <x-button :href="route('login')">Masuk untuk checkout</x-button>
                @else
                    <x-button :href="route('checkout.show')">Lanjut ke checkout</x-button>
                @endguest
            </div>
        @endif
    </section>
@endsection
