<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Pengaturan</h1></div>
    </x-slot>
    <div class="page-container max-w-xl space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-foreground">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('admin.settings.update') }}" class="dashboard-card space-y-3">
            @csrf @method('PUT')
            <x-input-label for="commission_percent" value="Komisi platform (% dari subtotal produk, tanpa ongkir)" />
            <x-text-input id="commission_percent" name="commission_percent" type="number" step="0.01" min="0" max="50" :value="old('commission_percent', $commissionPercent)" required />
            <x-input-error :messages="$errors->get('commission_percent')" />
            <p class="text-xs text-muted-foreground">Hanya berlaku untuk pesanan baru. Pesanan yang sudah dibuat tetap memakai komisi saat pesanan itu dibuat.</p>
            <x-primary-button>Simpan</x-primary-button>
        </form>
    </div>
</x-app-layout>
