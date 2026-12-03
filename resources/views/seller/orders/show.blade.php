<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Pesanan masuk</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">{{ $order->code }}</h1></div>
    </x-slot>
    <main class="page-container max-w-4xl space-y-6 py-8">
        @if (session('status'))<p class="text-sm font-semibold text-ink">{{ session('status') }}</p>@endif
        @foreach ($errors->all() as $error)<p class="text-sm text-rose-700 dark:text-rose-300">{{ $error }}</p>@endforeach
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
    </main>
</x-app-layout>
