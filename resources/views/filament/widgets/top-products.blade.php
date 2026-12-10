<x-filament-widgets::widget>
    <x-filament::section heading="Produk terlaris (30 hari)">
        <x-slot name="afterHeader">
            <x-filament::link :href="$pdfUrl" icon="heroicon-o-arrow-down-tray" data-report-pdf>Unduh laporan penjualan (PDF)</x-filament::link>
        </x-slot>
        @if ($products->isEmpty())
            <p class="klaso-empty">Belum ada penjualan dalam 30 hari terakhir.</p>
        @else
            <table class="klaso-rank">
                <thead>
                    <tr><th scope="col">#</th><th scope="col">Produk</th><th scope="col" class="klaso-num">Terjual</th><th scope="col" class="klaso-num">Pendapatan</th></tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td class="klaso-rank-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="klaso-rank-name">{{ $product->product_title }}</td>
                            <td class="klaso-num">{{ $product->quantity }} pcs</td>
                            <td class="klaso-num">{{ $rupiah($product->revenue) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
