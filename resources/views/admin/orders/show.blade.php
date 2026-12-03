<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Pesanan</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">{{ $order->code }}</h1></div>
    </x-slot>
    <div class="page-container max-w-4xl space-y-6 py-8">
        @if (session('status'))<p class="text-sm font-semibold text-foreground">{{ session('status') }}</p>@endif
        @foreach ($errors->all() as $error)<p class="text-sm text-destructive">{{ $error }}</p>@endforeach
        <p class="text-sm">Seller: <strong>{{ $order->seller->bussiness_name ?? $order->seller->name }}</strong> · Customer: <strong>{{ $order->checkout->customer?->name ?? '-' }}</strong> ({{ $order->checkout->customer?->email }}) · Pembayaran: {{ $order->checkout->payment_status->label() }}@if ($order->checkout->payment_type) ({{ $order->checkout->payment_type }}, {{ $order->checkout->gateway_reference }})@endif</p>
        @include('partials.order-detail')
        @if (in_array($order->status, [\App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::Processing], true))
            <form method="POST" action="{{ route('admin.orders.cancel', $order->code) }}" class="dashboard-card space-y-2 text-sm" onsubmit="return confirm('Batalkan pesanan ini? Dana harus dikembalikan manual.')">
                @csrf
                <x-input-label for="reason" value="Alasan pembatalan (terlihat oleh customer)" />
                <textarea id="reason" name="reason" rows="2" required maxlength="500" class="form-control">{{ old('reason') }}</textarea>
                <x-danger-button>Batalkan pesanan</x-danger-button>
                <p class="text-xs text-muted-foreground">Stok dikembalikan otomatis. Refund Rp {{ number_format($order->subtotal + $order->shipping_cost - $order->discount, 0, ',', '.') }} dilakukan manual.</p>
            </form>
        @endif
        <a href="{{ route('admin.orders.index') }}" class="text-sm underline">← Semua pesanan</a>
    </div>
</x-app-layout>
