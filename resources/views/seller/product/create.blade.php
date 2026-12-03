<x-app-layout>
    <x-slot name="header"><div><p class="eyebrow">Produk saya</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Ajukan produk baru</h1></div></x-slot>
    <div class="page-container max-w-5xl space-y-6 py-8 sm:py-10">
        <p class="dashboard-card text-sm leading-6 text-muted-foreground">Produk baru ditinjau admin sebelum tampil di katalog. Tidak ada biaya listing; platform memotong komisi dari setiap penjualan.</p>
        <form method="POST" action="{{ route('seller.product.store') }}" enctype="multipart/form-data" class="dashboard-card space-y-5">
            @csrf
            @include('partials.product-form')
            <div class="flex flex-wrap justify-end gap-3 border-t border-border pt-5"><x-button :href="route('seller.product.index')" variant="secondary">Batal</x-button><x-button type="submit">Ajukan untuk ditinjau</x-button></div>
        </form>
    </div>
</x-app-layout>
