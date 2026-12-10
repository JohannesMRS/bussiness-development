<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Ruang kerja admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Dashboard</h1></div>
            <p class="text-sm text-muted-foreground">Ringkasan katalog dan pengajuan seller</p>
        </div>
    </x-slot>
    <div class="page-container space-y-8 py-8 sm:py-10">
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4 text-sm">
            <article class="dashboard-card"><p class="text-muted-foreground">GMV (checkout lunas)</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">Rp {{ number_format($report['gmv'], 0, ',', '.') }}</p><p class="text-xs text-muted-foreground">{{ $report['paid_checkouts'] }} checkout · voucher Rp {{ number_format($report['voucher_cost'], 0, ',', '.') }}</p></article>
            <article class="dashboard-card"><p class="text-muted-foreground">Komisi diterima</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">Rp {{ number_format($report['commission_earned'], 0, ',', '.') }}</p><p class="text-xs text-muted-foreground">+ Rp {{ number_format($report['commission_pending'], 0, ',', '.') }} dari pesanan berjalan</p></article>
            <a href="{{ route('admin.payouts.index') }}" class="dashboard-card"><p class="text-muted-foreground">Pencairan menunggu</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">{{ $report['payouts_requested']['count'] }}</p><p class="text-xs text-muted-foreground">Rp {{ number_format($report['payouts_requested']['amount'], 0, ',', '.') }}</p></a>
            <a href="{{ route('admin.orders.index') }}" class="dashboard-card"><p class="text-muted-foreground">Refund manual terbuka</p><p class="mt-2 font-heading text-2xl font-bold text-foreground">{{ $report['refunds_open'] }}</p></a>
        </section>
        <section class="dashboard-card text-sm">
            <h2 class="font-bold text-foreground">Pesanan per status</h2>
            <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1">
                @foreach (\App\Enums\OrderStatus::cases() as $orderStatus)
                    <a class="underline" href="{{ route('admin.orders.index', ['status' => $orderStatus->value]) }}">{{ $orderStatus->label() }}: {{ $report['order_counts'][$orderStatus->value] ?? 0 }}</a>
                @endforeach
            </div>
        </section>
        <p><a data-report-pdf href="{{ route('admin.report.pdf') }}" class="inline-flex min-h-11 items-center text-sm font-semibold underline underline-offset-4">Unduh laporan penjualan (PDF)</a></p>
        @include('partials.sales-daily', ['daily' => $report['daily'], 'topProducts' => $report['top_products']])

        <section class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            @foreach ([['label' => 'Total seller', 'value' => $sellerCount, 'tone' => 'primary'], ['label' => 'Seller aktif', 'value' => $activeSellerCount, 'tone' => 'accent'], ['label' => 'Menunggu tinjauan', 'value' => $productCounts['pending'] ?? 0, 'tone' => 'warning'], ['label' => 'Disetujui', 'value' => $productCounts['approved'] ?? 0, 'tone' => 'success'], ['label' => 'Ditolak', 'value' => $productCounts['rejected'] ?? 0, 'tone' => 'danger']] as $stat)
                <article class="dashboard-card {{ $loop->last ? 'col-span-2 lg:col-span-1' : '' }}">
                    <div class="flex items-center justify-between gap-2"><p class="text-xs font-semibold text-muted-foreground sm:text-sm">{{ $stat['label'] }}</p><span class="h-2.5 w-2.5 rounded-full {{ $stat['tone'] === 'accent' ? 'bg-accent' : ($stat['tone'] === 'danger' ? 'bg-destructive' : ($stat['tone'] === 'success' ? 'bg-success' : 'bg-primary')) }}"></span></div>
                    <p class="mt-4 font-heading text-3xl font-bold text-foreground sm:text-4xl">{{ $stat['value'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.4fr_.6fr]">
            <div class="dashboard-card overflow-hidden p-0">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border px-5 py-5 sm:px-6">
                    <div><h2 class="font-heading text-xl font-bold text-foreground">Produk terbaru</h2><p class="mt-1 text-sm text-muted-foreground">Pengajuan dan katalog terkini</p></div>
                    <x-button :href="route('admin.product.index')" variant="secondary">Kelola produk</x-button>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($recentProducts as $product)
                        <a href="{{ route('admin.product.show', $product) }}" class="flex min-h-16 items-center justify-between gap-4 px-5 py-4 transition hover:bg-primary/5 sm:px-6">
                            <div class="min-w-0"><p class="truncate font-semibold text-foreground">{{ $product->title }}</p><p class="mt-1 truncate text-xs text-muted-foreground">{{ $product->seller->bussiness_name ?: $product->seller->name }}</p></div>
                            <x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge>
                        </a>
                    @empty
                        <p class="p-6 text-sm text-muted-foreground">Belum ada produk.</p>
                    @endforelse
                </div>
            </div>

            <aside class="rounded-lg bg-asphalt p-6 text-white">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-white/15" aria-hidden="true"><x-icon name="plus" class="h-5 w-5" /></span>
                <h2 class="mt-5 font-heading text-2xl font-bold">Akses cepat</h2>
                <p class="mt-2 text-sm leading-6 text-white/80">Kelola listing dan akun seller dari satu tempat.</p>
                <div class="mt-6 grid gap-3">
                    <x-button :href="route('admin.product.create')" variant="inverse">Tambah produk admin</x-button>
                    <x-button :href="route('admin.seller.create')" variant="ghost" class="text-white hover:bg-white/10 hover:text-white">Buat akun seller</x-button>
                </div>
            </aside>
        </section>
    </div>
</x-app-layout>