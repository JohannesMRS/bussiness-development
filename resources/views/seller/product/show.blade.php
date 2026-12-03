<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Produk saya</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">{{ $product->title }}</h1></div>
            <x-button :href="route('seller.product.edit', $product)">Edit produk</x-button>
        </div>
    </x-slot>
    <div class="page-container grid gap-6 py-8 sm:py-10 lg:grid-cols-[1fr_.7fr]">
        <article class="dashboard-card space-y-5">
            <div class="flex flex-wrap gap-2"><x-badge>{{ $product->category->name }}</x-badge><x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge></div>
            @if ($product->rejection_reason)<p class="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm leading-6 text-destructive"><strong>Catatan admin:</strong> {{ $product->rejection_reason }}</p>@endif
            <div class="rounded-lg bg-accent p-4 text-accent-foreground"><p class="text-xs font-semibold">Harga</p><p class="font-heading text-2xl font-extrabold">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</p></div>
            <div><h2 class="font-heading text-lg font-bold text-foreground">Deskripsi singkat</h2><p class="mt-2 text-sm leading-7 text-muted-foreground">{{ $product->short_description }}</p></div>
            <div><h2 class="font-heading text-lg font-bold text-foreground">Deskripsi lengkap</h2><p class="mt-2 whitespace-pre-line text-sm leading-7 text-muted-foreground">{{ $product->full_description }}</p></div>
            <p class="border-t border-border pt-4 text-sm text-muted-foreground">Brand: {{ $product->brand?->name ?? '-' }} · Gender: {{ $product->gender->label() }} · Bahan: {{ $product->material ?? '-' }} · Berat: {{ $product->weight_grams }} g</p>
        </article>
        <aside class="space-y-4">
            @include('partials.product-inventory')
            <x-button :href="route('seller.product.index')" variant="quiet">← Kembali ke produk saya</x-button>
        </aside>
    </div>
</x-app-layout>
