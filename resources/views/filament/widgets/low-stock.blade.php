<x-filament-widgets::widget>
    <x-filament::section heading="Stok menipis">
        @if ($variants->isEmpty())
            <p class="klaso-empty">Semua varian stoknya aman.</p>
        @else
            <table class="klaso-rank">
                <thead>
                    <tr><th scope="col">Produk</th><th scope="col">Varian</th><th scope="col" class="klaso-num">Sisa</th></tr>
                </thead>
                <tbody>
                    @foreach ($variants as $variant)
                        <tr>
                            <td class="klaso-rank-name"><a href="{{ route('filament.seller.resources.produk.edit', $variant->product) }}" class="klaso-link">{{ $variant->product->title }}</a></td>
                            <td>{{ $variant->size }}, {{ $variant->color }}</td>
                            <td class="klaso-num"><strong>{{ $variant->stock === 0 ? 'Habis' : $variant->stock }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
