<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Jejak pembayaran</h1></div>
    </x-slot>
    <div class="page-container space-y-6 py-8 text-sm">
        <p class="text-muted-foreground">Setiap notifikasi, cek status, dan simulasi pembayaran dari gateway. Notifikasi yang tanda tangannya ditolak tidak mengubah apa pun dan isinya tidak disimpan.</p>
        <nav aria-label="Filter hasil" class="flex flex-wrap gap-2">
            <a href="{{ route('admin.payment-events.index') }}" @if ($outcome === null) aria-current="page" @endif @class(['inline-flex min-h-11 items-center rounded-md border border-border px-4 font-semibold', 'bg-primary text-primary-foreground' => $outcome === null])>Semua</a>
            @foreach ($outcomes as $key => $label)
                <a href="{{ route('admin.payment-events.index', ['outcome' => $key]) }}" @if ($outcome === $key) aria-current="page" @endif @class(['inline-flex min-h-11 items-center rounded-md border border-border px-4 font-semibold', 'bg-primary text-primary-foreground' => $outcome === $key])>{{ $label }}</a>
            @endforeach
        </nav>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted-foreground"><th class="px-4 py-2">Waktu</th><th>Pesanan</th><th>Sumber</th><th>Status</th><th>Jenis</th><th class="text-end">Nominal</th><th>Hasil</th></tr></thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr class="border-t border-border align-top">
                            <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ $event->created_at->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td class="font-mono text-xs">{{ $event->order_code ?? '–' }}</td>
                            <td>{{ $event->source }}</td>
                            <td>{{ $event->transaction_status ?? '–' }}</td>
                            <td>{{ $event->payment_type ?? '–' }}</td>
                            <td class="text-end tabular-nums">{{ $event->gross_amount !== null ? 'Rp '.number_format($event->gross_amount, 0, ',', '.') : '–' }}</td>
                            <td @class(['font-semibold', 'text-destructive' => $event->outcome !== 'processed'])>{{ $outcomes[$event->outcome] ?? $event->outcome }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-muted-foreground">Belum ada catatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $events->links() }}
    </div>
</x-app-layout>
