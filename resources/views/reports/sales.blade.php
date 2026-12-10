<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan penjualan — {{ $title }}</title>
    <style>
        /* dompdf: plain CSS 2.1 only, and DejaVu Sans because it has the glyphs the app uses. */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f1110; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 22px 0 6px; border-bottom: 2px solid #0f1110; padding-bottom: 3px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #c8f03c; padding: 5px 6px; }
        td { padding: 4px 6px; border-bottom: 1px solid #ddd; }
        .num { text-align: right; }
    </style>
</head>
<body>
    @php($rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.'))
    <h1>Laporan penjualan</h1>
    <p class="muted">{{ $title }} · {{ $days }} hari terakhir · dibuat {{ $generatedAt->timezone(config('marketplace.report_timezone'))->format('d M Y H:i') }}</p>

    <h2>Ringkasan</h2>
    <table>
        @foreach ($summary as $label => $value)
            <tr><td>{{ $label }}</td><td class="num">{{ is_int($value) ? $rupiah($value) : $value }}</td></tr>
        @endforeach
    </table>

    <h2>Pesanan per status</h2>
    <table>
        @forelse ($orderCounts as $status => $count)
            <tr><td>{{ \App\Enums\OrderStatus::tryFrom((string) $status)?->label() ?? $status }}</td><td class="num">{{ $count }}</td></tr>
        @empty
            <tr><td class="muted">Belum ada pesanan.</td></tr>
        @endforelse
    </table>

    <h2>Produk terlaris</h2>
    <table>
        <thead><tr><th>Produk</th><th class="num">Terjual</th><th class="num">Pendapatan</th></tr></thead>
        @forelse ($report['top_products'] as $product)
            <tr><td>{{ $product->product_title }}</td><td class="num">{{ $product->quantity }}</td><td class="num">{{ $rupiah($product->revenue) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">Belum ada penjualan pada periode ini.</td></tr>
        @endforelse
    </table>

    <h2>Penjualan per hari</h2>
    <table>
        <thead><tr><th>Tanggal</th><th class="num">Pesanan</th><th class="num">Penjualan</th></tr></thead>
        @foreach ($report['daily'] as $day)
            <tr><td>{{ \Carbon\Carbon::parse($day['date'])->format('d M Y') }}</td><td class="num">{{ $day['orders'] }}</td><td class="num">{{ $rupiah($day['revenue']) }}</td></tr>
        @endforeach
    </table>
</body>
</html>
