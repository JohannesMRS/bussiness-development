{{-- Items, totals and shipping info of one order, for the seller and admin pages. Expects $order with items and checkout. --}}
@php($address = $order->checkout->shipping_address)
<section class="dashboard-card space-y-3 text-sm">
    <p class="flex flex-wrap items-center gap-2"><strong>{{ $order->code }}</strong> <x-status-badge :status="$order->status" /> · dibuat {{ $order->created_at->format('d M Y H:i') }}@if ($order->paid_at) · dibayar {{ $order->paid_at->format('d M Y H:i') }}@endif</p>
    <div class="overflow-x-auto"><table class="w-full text-left">
        <thead><tr class="text-muted-foreground"><th>Produk</th><th>SKU</th><th>Harga</th><th>Jumlah</th><th>Total</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr class="border-t border-border"><td class="py-1">{{ $item->product_title }} ({{ $item->size }}, {{ $item->color }})</td><td>{{ $item->sku }}</td><td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td>{{ $item->quantity }}</td><td>Rp {{ number_format($item->line_total, 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table></div>
    <dl class="grid gap-1 sm:grid-cols-2">
        <div><dt class="text-muted-foreground">Subtotal</dt><dd>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</dd></div>
        <div><dt class="text-muted-foreground">Ongkir ({{ $order->courier_name }} {{ $order->courier_service }}, {{ number_format($order->weight_grams, 0, ',', '.') }} g)</dt><dd>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</dd></div>
        <div><dt class="text-muted-foreground">Komisi platform ({{ $order->commission_bp / 100 }}%)</dt><dd>−Rp {{ number_format($order->commission_amount, 0, ',', '.') }}</dd></div>
        @if ($order->discount)<div><dt class="text-muted-foreground">Diskon voucher (ditanggung platform)</dt><dd>Rp {{ number_format($order->discount, 0, ',', '.') }}</dd></div>@endif
        <div><dt class="text-muted-foreground">Pendapatan seller</dt><dd><strong>Rp {{ number_format($order->seller_net, 0, ',', '.') }}</strong></dd></div>
    </dl>
    <div>
        <p class="text-muted-foreground">Kirim ke</p>
        <p>{{ $address['recipient_name'] }} · {{ $address['phone'] }}</p>
        <p>{{ $address['street'] }}, {{ $address['destination_label'] }} {{ $address['postal_code'] }}</p>
    </div>
    @if ($order->tracking_number)<p>Resi: <strong>{{ $order->tracking_number }}</strong> (dikirim {{ $order->shipped_at->format('d M Y H:i') }})</p>@endif
    @if ($order->completed_at)<p>Selesai {{ $order->completed_at->format('d M Y H:i') }}</p>@endif
    @if ($order->cancelled_at)<p class="text-destructive">Dibatalkan {{ $order->cancelled_at->format('d M Y H:i') }}@if ($order->cancellation_reason): {{ $order->cancellation_reason }}@endif</p>@endif
</section>
