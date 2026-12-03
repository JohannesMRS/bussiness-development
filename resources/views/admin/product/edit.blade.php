<x-app-layout>
    <x-slot name="header"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Katalog</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Edit produk</h1></div></x-slot>
    <main class="page-container max-w-5xl space-y-6 py-8 sm:py-10">
        <div class="dashboard-card flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="font-display text-xl font-bold text-ink">{{ $product->title }}</h2><p class="mt-1 text-sm text-muted">{{ $product->seller->bussiness_name ?: $product->seller->name }}</p></div>
            <x-badge :variant="match($product->status) {'approved' => 'success', 'pending' => 'warning', default => 'danger'}">{{ match($product->status) {'approved' => 'Disetujui', 'pending' => 'Menunggu tinjauan', default => 'Ditolak'} }}</x-badge>
        </div>
        <form method="POST" action="{{ route('admin.product.update', $product) }}" enctype="multipart/form-data" class="dashboard-card space-y-5">
            @csrf @method('PUT')
            @include('partials.product-form', ['product' => $product])
            <div class="flex justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-700"><x-button :href="route('admin.product.index')" variant="secondary">Kembali</x-button><x-button type="submit">Simpan perubahan</x-button></div>
        </form>
    </main>
</x-app-layout>
