<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Panel admin</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Brand</h1></div>
    </x-slot>
    <main class="page-container space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-ink">{{ session('status') }}</p>@endif
        <x-input-error :messages="$errors->get('brand')" />
        <form method="POST" action="{{ route('admin.brands.store') }}" class="dashboard-card flex flex-wrap items-end gap-3">
            @csrf
            <div><x-input-label for="name" value="Brand baru" /><x-text-input id="name" name="name" :value="old('name')" required maxlength="100" /></div>
            <x-primary-button>Tambah</x-primary-button>
            <div class="w-full"><x-input-error :messages="$errors->get('name')" /><x-input-error :messages="$errors->get('slug')" /></div>
        </form>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted"><th class="px-4 py-2">Nama</th><th>Slug</th><th>Produk</th><th></th></tr></thead>
                <tbody>
                    @forelse ($brands as $brand)
                        <tr class="border-t border-slate-200 dark:border-slate-700">
                            <td class="px-4 py-2">
                                <form method="POST" action="{{ route('admin.brands.update', $brand) }}" class="flex gap-2">@csrf @method('PUT')
                                    <input name="name" value="{{ $brand->name }}" required maxlength="100" class="form-control" aria-label="Nama brand {{ $brand->name }}">
                                    <button class="underline">Simpan</button>
                                </form>
                            </td>
                            <td>{{ $brand->slug }}</td>
                            <td>{{ $brand->products_count }}</td>
                            <td class="px-4 py-2">
                                @if ($brand->products_count === 0)
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Hapus brand ini?')">@csrf @method('DELETE')<button class="underline text-red-600">Hapus</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-muted">Belum ada brand.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </main>
</x-app-layout>
