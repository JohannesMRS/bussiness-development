<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-foreground leading-tight">
            Dashboard Seller
        </h2>
    </x-slot>
        <x-slot name="header">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div><p class="eyebrow">Ruang kerja seller</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Halo, {{ auth()->user()->name }}</h1></div>
                <x-button :href="route('seller.product.create')">+ Ajukan produk</x-button>
            </div>
        </x-slot>
        <div class="page-container space-y-8 py-8 sm:py-10">
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4 text-sm">
                <a href="{{ route('seller.orders.index') }}" class="dashboard-card"><p class="text-muted-foreground">Perlu diproses / dikirim</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">{{ $report['to_process'] }}</p></a>
                <a href="{{ route('seller.balance.index') }}" class="dashboard-card"><p class="text-muted-foreground">Saldo bisa dicairkan</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">Rp {{ number_format($report['available'], 0, ',', '.') }}</p><p class="text-xs text-muted-foreground">Saldo Rp {{ number_format($report['balance'], 0, ',', '.') }}</p></a>
                <article class="dashboard-card"><p class="text-muted-foreground">Pendapatan selesai</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">Rp {{ number_format($report['earned'], 0, ',', '.') }}</p></article>
                <article class="dashboard-card"><p class="text-muted-foreground">Pendapatan berjalan</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">Rp {{ number_format($report['in_progress'], 0, ',', '.') }}</p><p class="text-xs text-muted-foreground">Masuk saldo saat pesanan selesai</p></article>
            </section>
            @if ($report['low_stock']->isNotEmpty())
                <section class="dashboard-card text-sm">
                    <h2 class="font-bold text-foreground">Stok menipis (≤ {{ config('marketplace.low_stock_threshold') }})</h2>
                    <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                        @foreach ($report['low_stock'] as $variant)
                            <li><a class="underline" href="{{ route('seller.product.edit', $variant->product) }}">{{ $variant->product->title }}</a> · {{ $variant->size }}, {{ $variant->color }} · <strong>{{ $variant->stock === 0 ? 'habis' : 'sisa '.$variant->stock }}</strong></li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <p><a data-report-pdf href="{{ route('seller.report.pdf') }}" class="inline-flex min-h-11 items-center text-sm font-semibold underline underline-offset-4">Unduh laporan penjualan (PDF)</a></p>
            @include('partials.sales-daily', ['daily' => $report['daily'], 'topProducts' => $report['top_products']])

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ([['label' => 'Menunggu tinjauan', 'status' => 'pending', 'tone' => 'bg-accent'], ['label' => 'Disetujui', 'status' => 'approved', 'tone' => 'bg-success'], ['label' => 'Perlu diperbaiki', 'status' => 'rejected', 'tone' => 'bg-destructive']] as $stat)
                    <article class="dashboard-card flex items-center justify-between gap-4">
                        <div><p class="text-sm font-semibold text-muted-foreground">{{ $stat['label'] }}</p><p class="mt-2 font-heading text-3xl font-bold text-foreground">{{ $productCounts[$stat['status']] ?? 0 }}</p></div>
                        <span class="h-12 w-12 rounded-lg {{ $stat['tone'] }} opacity-20" aria-hidden="true"></span>
                    </article>
                @endforeach
            </section>

            <section class="dashboard-card overflow-hidden p-0">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border px-5 py-5 sm:px-6">
                    <div><h2 class="font-heading text-xl font-bold text-foreground">Produk terbaru</h2><p class="mt-1 text-sm text-muted-foreground">Status pengajuan dan informasi produk Anda</p></div>
                    <x-button :href="route('seller.product.index')" variant="secondary">Semua produk</x-button>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($products as $product)
                        <a href="{{ route('seller.product.show', $product) }}" class="flex min-h-16 items-center justify-between gap-4 px-5 py-4 transition hover:bg-primary/5 sm:px-6">
                            <div class="min-w-0"><p class="truncate font-semibold text-foreground">{{ $product->title }}</p><p class="mt-1 truncate text-xs text-muted-foreground">{{ $product->category->name }} · Rp {{ number_format((int) $product->price, 0, ',', '.') }}</p>
                                @if ($product->rejection_reason)<p class="mt-1 text-xs font-medium text-destructive">{{ $product->rejection_reason }}</p>@endif
                            </div>
                            <x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge>
                        </a>
                    @empty
                        <div class="p-6"><x-empty-state title="Belum ada produk" description="Ajukan produk pertama Anda untuk mulai tampil di katalog." :action="'Ajukan produk'" :href="route('seller.product.create')" /></div>
                    @endforelse
                </div>
                <div class="px-5 py-4 sm:px-6">{{ $products->links() }}</div>
            </section>
    </div>
</x-app-layout>