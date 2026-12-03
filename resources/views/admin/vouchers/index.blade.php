<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Panel admin</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Voucher</h1></div>
            <x-button :href="route('admin.vouchers.create')">+ Buat voucher</x-button>
        </div>
    </x-slot>
    <main class="page-container space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-ink">{{ session('status') }}</p>@endif
        <p class="text-muted">Diskon voucher ditanggung platform: saldo seller tidak berkurang. Pemakaian dihitung dari checkout yang menunggu bayar atau lunas; checkout yang kedaluwarsa/batal mengembalikan kuota.</p>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted"><th class="px-4 py-2">Kode</th><th>Diskon</th><th>Min. belanja</th><th>Dipakai / kuota</th><th>Berlaku</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($vouchers as $voucher)
                        <tr class="border-t border-slate-200 dark:border-slate-700">
                            <td class="px-4 py-2"><a class="font-semibold underline" href="{{ route('admin.vouchers.edit', $voucher) }}">{{ $voucher->code }}</a></td>
                            <td>{{ $voucher->type === \App\Enums\VoucherType::Percent ? $voucher->value.'%' : 'Rp '.number_format($voucher->value, 0, ',', '.') }}@if ($voucher->max_discount) (maks Rp {{ number_format($voucher->max_discount, 0, ',', '.') }})@endif</td>
                            <td>Rp {{ number_format($voucher->min_spend, 0, ',', '.') }}</td>
                            <td>{{ $voucher->active_uses_count }} / {{ $voucher->quota ?? '∞' }}</td>
                            <td>{{ $voucher->starts_at?->format('d M Y') ?? '–' }} s.d. {{ $voucher->ends_at?->format('d M Y') ?? '–' }}</td>
                            <td>{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-muted">Belum ada voucher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $vouchers->links() }}
    </main>
</x-app-layout>
