<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Kategori</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">{{ $category ? 'Ubah '.$category->name : 'Tambah kategori' }}</h1></div>
    </x-slot>
    <main class="page-container max-w-2xl py-8 text-sm">
        <form method="POST" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="dashboard-card grid gap-4">
            @csrf
            @if ($category) @method('PUT') @endif
            <div><x-input-label for="name" value="Nama" /><x-text-input id="name" name="name" :value="old('name', $category?->name)" required maxlength="100" /><x-input-error :messages="$errors->get('name')" /></div>
            <div><x-input-label for="slug" value="Slug (kosong = dari nama)" /><x-text-input id="slug" name="slug" :value="old('slug', $category?->slug)" maxlength="100" /><x-input-error :messages="$errors->get('slug')" /></div>
            <div>
                <x-input-label for="size_chart" value="Size chart default kategori (opsional; baris pertama = judul kolom, pisahkan dengan koma)" />
                <textarea id="size_chart" name="size_chart" rows="6" class="form-control font-mono text-sm" placeholder="EU, Panjang kaki (cm)&#10;40, 25&#10;41, 25.7">{{ old('size_chart', $category?->sizeChart?->toText()) }}</textarea>
                <x-input-error :messages="$errors->get('size_chart')" />
            </div>
            <div class="flex gap-3"><x-primary-button>Simpan</x-primary-button><a href="{{ route('admin.categories.index') }}" class="underline">Batal</a></div>
        </form>
    </main>
</x-app-layout>
