<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Detail katalog</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">{{ $product->title }}</h1></div>
            <x-button :href="route('admin.product.edit', $product)" variant="secondary">Edit produk</x-button>
        </div>
    </x-slot>
    <div class="page-container grid gap-6 py-8 sm:py-10 lg:grid-cols-[1fr_.85fr]">
        <article class="dashboard-card space-y-5">
            <div class="flex flex-wrap gap-2"><x-badge>{{ $product->category->name }}</x-badge><x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge>@if($product->is_featured)<x-badge variant="primary">Rekomendasi</x-badge>@endif</div>
            <p class="text-sm leading-7 text-muted-foreground">{{ $product->short_description }}</p>
            <div class="rounded-lg bg-accent p-4 text-accent-foreground"><p class="text-xs font-semibold">Harga</p><p class="font-heading text-2xl font-extrabold">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</p></div>
            <div><h2 class="font-heading text-lg font-bold text-foreground">Deskripsi lengkap</h2><p class="mt-2 whitespace-pre-line text-sm leading-7 text-muted-foreground">{{ $product->full_description }}</p></div>
            <div class="grid gap-3 border-t border-border pt-5 sm:grid-cols-2">
                <div><p class="text-xs font-semibold text-muted-foreground">Brand · Gender · Bahan</p><p class="mt-1 font-bold text-foreground">{{ $product->brand?->name ?? '-' }} · {{ $product->gender->label() }} · {{ $product->material ?? '-' }}</p></div>
                <div><p class="text-xs font-semibold text-muted-foreground">Jumlah dilihat</p><p class="mt-1 font-bold text-foreground">{{ $product->views_count }}</p></div>
            </div>
            @if ($product->rejection_reason)<p class="rounded-md bg-destructive/5 p-4 text-sm text-destructive"><strong>Alasan penolakan:</strong> {{ $product->rejection_reason }}</p>@endif
        </article>
        <aside class="space-y-5">
            <section class="dashboard-card">
                <h2 class="font-heading text-lg font-bold text-foreground">Informasi seller</h2>
                <p class="mt-3 font-semibold text-foreground">{{ $product->seller->bussiness_name ?: $product->seller->name }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ $product->seller->name }} · {{ $product->seller->bussiness_name }}</p>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">{{ $product->seller->bussiness_description }}</p>
            </section>
            @include('partials.product-inventory')
            <x-button :href="route('admin.product.index')" variant="quiet">← Kembali ke daftar produk</x-button>
        </aside>
    </div>
</x-app-layout>
