<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Pesanan masuk</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">{{ $order->code }}</h1></div>
    </x-slot>
    <div class="page-container max-w-4xl space-y-6 py-8">
        @if (session('status'))<p class="text-sm font-semibold text-foreground">{{ session('status') }}</p>@endif
        @foreach ($errors->all() as $error)<p class="text-sm text-destructive">{{ $error }}</p>@endforeach
        @include('partials.order-detail')
        @if ($order->status === \App\Enums\OrderStatus::Paid)
            <form method="POST" action="{{ route('seller.orders.process', $order->code) }}">@csrf<x-primary-button>Proses pesanan</x-primary-button></form>
        @elseif ($order->status === \App\Enums\OrderStatus::Processing)
            <form method="POST" action="{{ route('seller.orders.ship', $order->code) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <x-input-label for="tracking_number" value="Nomor resi {{ $order->courier_name }}" />
                    <x-text-input id="tracking_number" name="tracking_number" :value="old('tracking_number')" required maxlength="100" />
                </div>
                <x-primary-button>Tandai dikirim</x-primary-button>
            </form>
        @endif
        <a href="{{ route('seller.orders.index') }}" class="text-sm underline">← Semua pesanan</a>
    </div>
</x-app-layout>
