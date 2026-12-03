{{-- Daily sold orders as a plain bar list (functional; styled in Phase 7). Expects $daily and $topProducts. --}}
@php($maxRevenue = max(1, (int) $daily->max('revenue')))
<section class="grid gap-6 lg:grid-cols-[1.4fr_.6fr]">
    <div class="dashboard-card text-sm">
        <h2 class="font-bold text-ink">Penjualan {{ $daily->count() }} hari terakhir</h2>
        <p class="text-xs text-muted">Subtotal produk dari pesanan yang sudah dibayar (tanpa ongkir), per tanggal bayar.</p>
        <table class="mt-3 w-full text-left text-xs">
            <thead><tr class="text-muted"><th>Tanggal</th><th>Pesanan</th><th class="w-1/2">Penjualan</th></tr></thead>
            <tbody>
                @foreach ($daily->reverse() as $day)
                    <tr>
                        <td class="py-0.5 pe-2">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d M') }}</td>
                        <td>{{ $day['orders'] }}</td>
                        <td><div class="flex items-center gap-2"><span class="inline-block h-2 rounded bg-primary" style="width: {{ round($day['revenue'] / $maxRevenue * 100) }}%"></span><span class="whitespace-nowrap">Rp {{ number_format($day['revenue'], 0, ',', '.') }}</span></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="dashboard-card text-sm">
        <h2 class="font-bold text-ink">Terlaris {{ $daily->count() }} hari</h2>
        @forelse ($topProducts as $top)
            <p class="mt-2">{{ $top->product_title }}<br><span class="text-muted">{{ $top->quantity }} pcs · Rp {{ number_format($top->revenue, 0, ',', '.') }}</span></p>
        @empty
            <p class="mt-2 text-muted">Belum ada penjualan.</p>
        @endforelse
    </div>
</section>
