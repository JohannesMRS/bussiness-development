{{--
    Daily sales of sold orders as an SVG bar chart with a table fallback. Expects $daily (date, orders, revenue) and $topProducts.
    Each bar carries a <title>; the chart is summarised in <desc>; the exact numbers stay available in the table.
--}}
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $barWidth = 10;
    $gap = 4;
    $height = 120;
    $maxRevenue = max(1, (int) $daily->max('revenue'));
    $totalRevenue = (int) $daily->sum('revenue');
    $totalOrders = (int) $daily->sum('orders');
    $best = $daily->sortByDesc('revenue')->first();
    $dayLabel = fn (array $day): string => \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('d M');
@endphp
<section class="grid gap-6 lg:grid-cols-[1.4fr_.6fr]">
    <figure class="dashboard-card">
        <figcaption>
            <h2 id="sales-chart-title" class="text-lg font-bold text-foreground">Penjualan {{ $daily->count() }} hari terakhir</h2>
            <p class="mt-1 text-sm text-muted-foreground">Subtotal produk dari pesanan yang sudah dibayar (tanpa ongkir), per tanggal bayar.</p>
            <p class="mt-3 font-heading text-2xl font-bold tabular-nums text-foreground">{{ $rupiah($totalRevenue) }} <span class="font-sans text-sm font-normal text-muted-foreground">· {{ $totalOrders }} pesanan</span></p>
        </figcaption>

        <svg role="img" aria-labelledby="sales-chart-title sales-chart-desc" viewBox="0 0 {{ $daily->count() * ($barWidth + $gap) - $gap }} {{ $height }}" preserveAspectRatio="none" class="mt-5 h-36 w-full">
            <desc id="sales-chart-desc">Total {{ $daily->count() }} hari: {{ $rupiah($totalRevenue) }} dari {{ $totalOrders }} pesanan.@if ($best && $best['revenue'] > 0) Tertinggi {{ $dayLabel($best) }}: {{ $rupiah($best['revenue']) }}.@endif</desc>
            @foreach ($daily->values() as $index => $day)
                @php($barHeight = $day['revenue'] > 0 ? max(2, (int) round($day['revenue'] / $maxRevenue * $height)) : 1)
                <rect class="{{ $day['revenue'] > 0 ? 'fill-primary' : 'fill-border' }}" x="{{ $index * ($barWidth + $gap) }}" y="{{ $height - $barHeight }}" width="{{ $barWidth }}" height="{{ $barHeight }}"><title>{{ $dayLabel($day) }}: {{ $rupiah($day['revenue']) }}, {{ $day['orders'] }} pesanan</title></rect>
            @endforeach
        </svg>
        <div class="mt-2 grid text-[0.6875rem] text-muted-foreground" style="grid-template-columns: repeat({{ $daily->count() }}, minmax(0, 1fr))" aria-hidden="true">
            @foreach ($daily->values() as $index => $day)
                <span class="whitespace-nowrap">{{ $index % 5 === 0 ? $dayLabel($day) : '' }}</span>
            @endforeach
        </div>

        <details class="mt-4 text-sm">
            <summary class="inline-flex min-h-11 cursor-pointer items-center font-semibold text-foreground">Lihat sebagai tabel</summary>
            <div class="mt-2 max-h-80 overflow-y-auto">
                <table class="w-full text-left">
                    <thead class="sticky top-0 bg-card"><tr class="text-muted-foreground"><th scope="col" class="py-2">Tanggal</th><th scope="col" class="py-2">Pesanan</th><th scope="col" class="py-2 text-end">Penjualan</th></tr></thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($daily->reverse() as $day)
                            <tr><td class="py-1.5">{{ $dayLabel($day) }}</td><td class="tabular-nums">{{ $day['orders'] }}</td><td class="text-end tabular-nums">{{ $rupiah($day['revenue']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
    <div class="dashboard-card text-sm">
        <h2 class="text-lg font-bold text-foreground">Terlaris {{ $daily->count() }} hari</h2>
        @if ($topProducts->isEmpty())
            <p class="mt-3 text-muted-foreground">Belum ada penjualan.</p>
        @else
            <ol class="mt-3 divide-y divide-border">
                @foreach ($topProducts as $top)
                    <li class="flex items-start justify-between gap-3 py-2.5">
                        <span class="min-w-0 font-medium text-foreground">{{ $top->product_title }}</span>
                        <span class="shrink-0 text-end tabular-nums text-muted-foreground">{{ $top->quantity }} pcs<br>{{ $rupiah((int) $top->revenue) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
