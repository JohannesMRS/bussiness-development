@extends('layouts.public')

@section('title', 'Pesanan '.$checkout->code.' | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        @include('customer.partials.account-nav')
        @if (session('status'))<p class="text-sm text-ink">{{ session('status') }}</p>@endif
        @foreach ($errors->all() as $error)<p class="text-sm text-rose-700 dark:text-rose-300">{{ $error }}</p>@endforeach
        <div>
            <h1 class="font-display text-3xl font-bold text-ink">Pesanan {{ $checkout->code }}</h1>
            <p class="text-sm text-muted">Dibuat {{ $checkout->created_at->format('d M Y H:i') }} · Pembayaran: <strong>{{ $checkout->payment_status->label() }}</strong>
                @if ($checkout->payment_status === \App\Enums\PaymentStatus::Pending) · bayar sebelum {{ $checkout->expires_at->format('d M Y H:i') }} @endif</p>
            @if ($checkout->refund_required_at)
                <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">Pembayaran Anda diterima setelah pesanan ditutup. Admin akan mengembalikan dana Anda.</p>
            @endif
        </div>
        @if ($checkout->isAwaitingPayment())
            <div class="flex flex-wrap items-center gap-3">
                @if ($paymentAvailable)
                    <form method="POST" action="{{ route('account.orders.pay', $checkout->code) }}">@csrf<x-primary-button>Bayar sekarang (Rp {{ number_format($checkout->grand_total, 0, ',', '.') }})</x-primary-button></form>
                    @if ($checkout->payment_token)
                        <form method="POST" action="{{ route('account.orders.payment.refresh', $checkout->code) }}">@csrf<button class="text-sm underline">Saya sudah bayar, cek status</button></form>
                    @endif
                @else
                    <p class="text-sm text-muted">Pembayaran online belum diaktifkan di server ini.</p>
                @endif
                <form method="POST" action="{{ route('account.orders.cancel', $checkout->code) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf<button class="text-sm text-rose-700 underline">Batalkan pesanan</button></form>
            </div>
        @endif
        <div class="text-sm">
            <h2 class="font-bold text-ink">Dikirim ke</h2>
            <p>{{ $checkout->shipping_address['recipient_name'] }} · {{ $checkout->shipping_address['phone'] }}</p>
            <p class="text-muted">{{ $checkout->shipping_address['street'] }}, {{ $checkout->shipping_address['destination_label'] }} {{ $checkout->shipping_address['postal_code'] }}</p>
        </div>
        @foreach ($checkout->orders as $order)
            <div class="rounded-2xl border border-slate-200 p-4 text-sm dark:border-slate-700">
                <h2 class="font-bold text-ink">{{ $order->code }} · {{ $order->seller->bussiness_name ?? $order->seller->name }} · {{ $order->status->label() }}</h2>
                <ul class="mt-2 space-y-1">
                    @foreach ($order->items as $item)
                        <li>{{ $item->product_title }} ({{ $item->size }}, {{ $item->color }}) × {{ $item->quantity }} — Rp {{ number_format($item->line_total, 0, ',', '.') }}
                            @if ($item->review)
                                <span class="text-muted">· ulasan Anda: {{ str_repeat('★', $item->review->rating) }}</span>
                            @elseif ($order->status === \App\Enums\OrderStatus::Completed)
                                <form method="POST" action="{{ route('account.reviews.store', $item->id) }}" class="mt-1 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="rating" required class="form-control w-24"><option value="">Nilai</option>@for ($star = 5; $star >= 1; $star--)<option value="{{ $star }}">{{ $star }} ★</option>@endfor</select>
                                    <input name="body" maxlength="{{ \App\Models\Review::MAX_BODY }}" placeholder="Ceritakan ukuran, bahan, kualitas (opsional)" class="form-control min-w-64 flex-1">
                                    <button class="text-sm underline">Kirim ulasan</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-muted">Subtotal Rp {{ number_format($order->subtotal, 0, ',', '.') }} · {{ $order->courier_name }} {{ $order->courier_service }} Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}@if ($order->tracking_number) · resi <strong>{{ $order->tracking_number }}</strong>@endif</p>
                @if ($order->status === \App\Enums\OrderStatus::Shipped)
                    <form method="POST" action="{{ route('account.orders.complete', [$checkout->code, $order->code]) }}" class="mt-2">
                        @csrf
                        <x-primary-button>Pesanan diterima</x-primary-button>
                        <span class="ms-2 text-xs text-muted">Otomatis selesai {{ $order->shipped_at->addDays(config('marketplace.auto_complete_days'))->format('d M Y H:i') }}</span>
                    </form>
                @endif
                @if ($order->cancellation_reason)<p class="mt-2 text-rose-700 dark:text-rose-300">Dibatalkan: {{ $order->cancellation_reason }}</p>@endif
            </div>
        @endforeach
        <div class="space-y-1 text-ink">
            <p>Total produk: Rp {{ number_format($checkout->items_total, 0, ',', '.') }}</p>
            <p>Ongkir: Rp {{ number_format($checkout->shipping_total, 0, ',', '.') }}</p>
            @if ($checkout->discount_total)<p>Diskon voucher {{ $checkout->voucher_code }}: −Rp {{ number_format($checkout->discount_total, 0, ',', '.') }}</p>@endif
            <p class="text-lg">Total bayar: <strong>Rp {{ number_format($checkout->grand_total, 0, ',', '.') }}</strong></p>
        </div>
    </section>
@endsection
