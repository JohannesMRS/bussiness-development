@extends('layouts.public')

@section('title', 'Pesanan saya | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        @include('customer.partials.account-nav')
        <h1 class="font-display text-3xl font-bold text-ink">Pesanan saya</h1>
        @forelse ($checkouts as $checkout)
            <a href="{{ route('account.orders.show', $checkout->code) }}" class="block rounded-2xl border border-slate-200 p-4 text-sm hover:bg-primary/5 dark:border-slate-700">
                <p class="font-bold text-ink">{{ $checkout->code }} · {{ $checkout->payment_status->label() }}</p>
                <p class="text-muted">{{ $checkout->created_at->format('d M Y H:i') }} · {{ $checkout->orders->count() }} toko · Rp {{ number_format($checkout->grand_total, 0, ',', '.') }}</p>
                <p class="text-muted">{{ $checkout->orders->map(fn ($order) => ($order->seller->bussiness_name ?? $order->seller->name).': '.$order->status->label())->join(' · ') }}</p>
            </a>
        @empty
            <x-empty-state title="Belum ada pesanan" description="Pesanan yang Anda buat akan muncul di sini." :action="'Lihat katalog'" :href="route('catalog.index')" />
        @endforelse
        {{ $checkouts->links() }}
    </section>
@endsection
