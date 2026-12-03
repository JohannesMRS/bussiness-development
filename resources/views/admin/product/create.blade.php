<x-app-layout>
    <x-slot name="header"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Katalog</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Tambah produk untuk seller</h1></div></x-slot>
    <main class="page-container max-w-5xl space-y-6 py-8 sm:py-10">
        <div class="rounded-2xl border border-primary/15 bg-primary/5 p-5 text-sm leading-6 text-muted dark:border-slate-700">
            Produk yang ditambahkan admin langsung berstatus <strong class="text-ink">approved</strong>.
        </div>
        <form method="POST" action="{{ route('admin.product.store') }}" enctype="multipart/form-data" class="dashboard-card space-y-5">
            @csrf
            <div>
                <label for="seller_id" class="mb-2 block text-sm font-semibold text-ink">Pilih seller</label>
                <select id="seller_id" name="seller_id" required class="form-control">
                    <option value="">Pilih seller</option>
                    @foreach ($sellers as $seller)
                        <option value="{{ $seller->id }}" @selected(old('seller_id') == $seller->id)>{{ $seller->bussiness_name ?: $seller->name }}</option>
                    @endforeach
                </select>
                @error('seller_id')<x-input-error :messages="[$message]" />@enderror
            </div>

            @include('partials.product-form')
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-700">
                <x-button :href="route('admin.product.index')" variant="secondary">Batal</x-button>
                <x-button type="submit">Simpan produk</x-button>
            </div>
        </form>
    </main>
</x-app-layout>
