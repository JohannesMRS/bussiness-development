<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Ruang kerja seller</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Produk saya</h1></div>
            <x-button :href="route('seller.product.create')">+ Ajukan produk</x-button>
        </div>
    </x-slot>
    <div class="page-container space-y-5 py-8 sm:py-10">
        @if (session('success'))<p role="status" class="rounded-lg border border-success/40 bg-success/10 px-4 py-3 text-sm font-semibold text-foreground">{{ session('success') }}</p>@endif
        @forelse ($products as $product)
            <article class="dashboard-card">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2"><x-badge>{{ $product->category->name }}</x-badge><x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge></div>
                        <h2 class="mt-3 font-heading text-xl font-bold text-foreground"><a href="{{ route('seller.product.show', $product) }}" class="hover:text-primary">{{ $product->title }}</a></h2>
                        <p class="mt-1 text-sm text-muted-foreground">Rp {{ number_format((int) $product->price, 0, ',', '.') }} · Stok {{ $product->totalStock() }} · {{ $product->activeVariants->count() }} varian</p>
                        @if ($product->rejection_reason)<p class="mt-3 rounded-md bg-destructive/5 px-4 py-3 text-sm leading-6 text-destructive"><strong>Catatan admin:</strong> {{ $product->rejection_reason }}</p>@endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-button :href="route('seller.product.show', $product)" variant="secondary">Detail</x-button>
                        <x-button :href="route('seller.product.edit', $product)" variant="secondary">Edit</x-button>
                        <form method="POST" action="{{ route('seller.product.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf @method('DELETE')<x-button type="submit" variant="danger">Hapus</x-button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <x-empty-state title="Belum ada produk" description="Mulai dengan mengajukan sepatu atau hoodie pertama Anda." :action="'Ajukan produk'" :href="route('seller.product.create')" />
        @endforelse
        {{ $products->links() }}
    </div>
</x-app-layout>
