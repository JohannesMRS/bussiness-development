<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Kategori</h1></div>
            <x-button :href="route('admin.categories.create')">+ Tambah kategori</x-button>
        </div>
    </x-slot>
    <div class="page-container space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-foreground">{{ session('status') }}</p>@endif
        <x-input-error :messages="$errors->get('category')" />
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted-foreground"><th class="px-4 py-2">Nama</th><th>Slug</th><th>Produk</th><th>Size chart</th><th></th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr class="border-t border-border">
                            <td class="px-4 py-2 font-semibold">{{ $category->name }}</td>
                            <td>{{ $category->slug }}</td>
                            <td>{{ $category->products_count }}</td>
                            <td>{{ $category->sizeChart ? 'Ada' : '–' }}</td>
                            <td class="flex gap-3 px-4 py-2">
                                <a class="underline" href="{{ route('admin.categories.edit', $category) }}">Ubah</a>
                                @if ($category->products_count === 0)
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="underline text-destructive">Hapus</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-muted-foreground">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-app-layout>
