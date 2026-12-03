@extends('layouts.public')

@section('title', 'Checkout | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        <h1 class="font-display text-3xl font-bold text-ink">Checkout</h1>
        @foreach ($notices as $notice)<p class="text-sm text-rose-700 dark:text-rose-300">{{ $notice }}</p>@endforeach
        @foreach ($errors->all() as $error)<p class="text-sm text-rose-700 dark:text-rose-300">{{ $error }}</p>@endforeach

        <form method="GET" action="{{ route('checkout.show') }}" class="flex flex-wrap items-end gap-2 text-sm">
            <label>
                <span class="block text-xs text-muted">Kirim ke</span>
                <select name="address" class="form-control" onchange="this.form.submit()">
                    @foreach ($addresses as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $address->id)>{{ $option->label }} — {{ $option->recipient_name }}, {{ $option->destination_label }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button class="underline">Pakai alamat ini</button></noscript>
            <a class="underline" href="{{ route('account.addresses.create', ['next' => 'checkout']) }}">+ Alamat baru</a>
        </form>
        <p class="text-sm text-muted">{{ $address->street }}, {{ $address->destination_label }} {{ $address->postal_code }} · {{ $address->phone }}</p>

        <form method="GET" action="{{ route('checkout.show') }}" class="flex flex-wrap items-end gap-2 text-sm">
            <input type="hidden" name="address" value="{{ $address->id }}">
            <label><span class="block text-xs text-muted">Kode voucher</span><input name="voucher" value="{{ $voucherCode }}" maxlength="40" class="form-control uppercase"></label>
            <button class="underline">Pakai</button>
            @if ($voucherError)<span class="text-rose-700 dark:text-rose-300">{{ $voucherError }}</span>@endif
            @if ($voucherPreview)<span class="text-ink">Voucher {{ $voucherPreview['voucher']->code }}: −Rp {{ number_format($voucherPreview['discount'], 0, ',', '.') }}</span>@endif
        </form>

        <form method="POST" action="{{ route('checkout.store') }}" class="space-y-4"
              x-data="{ costs: {}, get shipping() { return Object.values(this.costs).reduce((a, b) => a + b, 0) } }">
            @csrf
            <input type="hidden" name="address_id" value="{{ $address->id }}">
            @if ($voucherPreview)<input type="hidden" name="voucher_code" value="{{ $voucherPreview['voucher']->code }}">@endif
            @foreach ($shipments as $shipment)
                <div class="rounded-2xl border border-slate-200 p-4 text-sm dark:border-slate-700">
                    <h2 class="font-bold text-ink">{{ $shipment['seller']->bussiness_name ?? $shipment['seller']->name }}</h2>
                    <ul class="mt-2 space-y-1">
                        @foreach ($shipment['items'] as $item)
                            <li>{{ $item->variant->product->title }} ({{ $item->variant->size }}, {{ $item->variant->color }}) × {{ $item->quantity }} — Rp {{ number_format($item->lineTotal(), 0, ',', '.') }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-muted">Subtotal Rp {{ number_format($shipment['subtotal'], 0, ',', '.') }} · berat {{ number_format($shipment['weight'], 0, ',', '.') }} g</p>
                    @if ($shipment['error'])
                        <p class="mt-2 text-rose-700 dark:text-rose-300">{{ $shipment['error'] }}</p>
                    @else
                        <fieldset class="mt-2 space-y-1">
                            <legend class="font-semibold text-ink">Pilih kurir</legend>
                            @foreach ($shipment['rates'] as $rate)
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="shipping[{{ $shipment['seller']->id }}]" value="{{ $rate->key() }}" required
                                           @checked(old('shipping.'.$shipment['seller']->id) === $rate->key())
                                           @change="costs[{{ $shipment['seller']->id }}] = {{ $rate->cost }}">
                                    {{ $rate->courierName }} {{ $rate->service }} ({{ $rate->description }}) — Rp {{ number_format($rate->cost, 0, ',', '.') }}@if ($rate->etd), {{ $rate->etd }} hari @endif
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                </div>
            @endforeach
            @php($itemsTotal = (int) collect($shipments)->sum('subtotal'))
            @php($discount = $voucherPreview['discount'] ?? 0)
            <div class="space-y-1 text-ink">
                <p>Total produk: Rp {{ number_format($itemsTotal, 0, ',', '.') }}</p>
                <p>Ongkir: Rp <span x-text="shipping.toLocaleString('id-ID')">0</span></p>
                @if ($discount)<p>Diskon voucher: −Rp {{ number_format($discount, 0, ',', '.') }}</p>@endif
                <p class="text-lg">Total bayar: <strong>Rp <span x-text="({{ $itemsTotal - $discount }} + shipping).toLocaleString('id-ID')">{{ number_format($itemsTotal - $discount, 0, ',', '.') }}</span></strong></p>
                <p class="text-xs text-muted">Total akhir dihitung ulang oleh server saat pesanan dibuat. Pembayaran harus selesai dalam {{ config('marketplace.payment_window_hours') }} jam.</p>
            </div>
            <x-primary-button :disabled="collect($shipments)->contains(fn ($shipment) => $shipment['error'] !== null)">Buat pesanan</x-primary-button>
        </form>
    </section>
@endsection
