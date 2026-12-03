<x-app-layout>
    <x-slot name="header"><div><p class="eyebrow">Produk saya</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Edit produk</h1></div></x-slot>
    <div class="page-container max-w-5xl space-y-6 py-8 sm:py-10">
        <div class="dashboard-card space-y-2 text-sm leading-6 text-muted-foreground">
            <div class="flex flex-wrap items-center gap-2"><x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge>@if ($product->rejection_reason)<x-badge variant="danger">{{ $product->rejection_reason }}</x-badge>@endif</div>
            <p>Mengubah nama, deskripsi, kategori, brand, gender, bahan, atau foto akan mengirim produk untuk ditinjau ulang. Perubahan harga, stok, dan varian langsung berlaku.</p>
        </div>
        <form method="POST" action="{{ route('seller.product.update', $product) }}" enctype="multipart/form-data" class="dashboard-card space-y-5">
            @csrf @method('PUT')
            @include('partials.product-form', ['product' => $product])
            <div class="flex flex-wrap justify-end gap-3 border-t border-border pt-5"><x-button :href="route('seller.product.index')" variant="secondary">Batal</x-button><x-button type="submit">Simpan perubahan</x-button></div>
        </form>
    </div>
</x-app-layout>
