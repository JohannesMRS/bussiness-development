<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Manajemen seller</h1></div>
            <x-button :href="route('admin.seller.create')">+ Buat akun seller</x-button>
        </div>
    </x-slot>
    <div class="page-container space-y-5 py-8 sm:py-10">
        @if (session('success'))<p role="status" class="rounded-lg border border-success/40 bg-success/10 px-4 py-3 text-sm font-semibold text-foreground">{{ session('success') }}</p>@endif
        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($sellers as $seller)
                <article class="dashboard-card flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">{{ $seller->name }}</p><h2 class="mt-1 truncate font-heading text-xl font-bold text-foreground">{{ $seller->bussiness_name ?: $seller->name }}</h2></div>
                        <x-badge :variant="$seller->is_active ? 'success' : 'danger'">{{ $seller->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    </div>
                    <p class="mt-3 truncate text-sm text-muted-foreground">{{ $seller->email }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $seller->bussiness_name }}</p>
                    <div class="mt-5 flex gap-2 border-t border-border pt-4">
                        <x-button :href="route('admin.seller.edit', $seller)" variant="secondary" class="flex-1">Edit & reset password</x-button>
                        <form method="POST" action="{{ route('admin.seller.active', $seller) }}">
                            @csrf @method('PATCH')
                            <x-button type="submit" :variant="$seller->is_active ? 'danger' : 'primary'">{{ $seller->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 xl:col-span-3"><x-empty-state title="Belum ada akun seller" description="Buat akun agar toko bisa mengelola produk dan pesanannya sendiri." :action="'Buat akun seller'" :href="route('admin.seller.create')" /></div>
            @endforelse
        </section>
        {{ $sellers->links() }}
    </div>
</x-app-layout>