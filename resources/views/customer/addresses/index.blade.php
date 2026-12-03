@extends('layouts.public')

@section('title', 'Alamat saya | Bussiness Development')

@section('content')
    <section class="page-container space-y-6 py-8">
        @include('customer.partials.account-nav')
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display text-3xl font-bold text-ink">Alamat saya</h1>
            <x-button :href="route('account.addresses.create')">+ Tambah alamat</x-button>
        </div>
        @if (session('status'))<p class="text-sm text-ink">{{ session('status') }}</p>@endif
        @forelse ($addresses as $address)
            <article class="rounded-2xl border border-slate-200 p-4 text-sm dark:border-slate-700">
                <p class="font-bold text-ink">{{ $address->label }} @if ($address->is_default)<x-badge variant="primary">Utama</x-badge>@endif</p>
                <p class="mt-1 text-ink">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                <p class="text-muted">{{ $address->street }}, {{ $address->destination_label }} {{ $address->postal_code }}</p>
                <div class="mt-2 flex gap-3">
                    <a class="underline" href="{{ route('account.addresses.edit', $address->id) }}">Ubah</a>
                    <form method="POST" action="{{ route('account.addresses.destroy', $address->id) }}" onsubmit="return confirm('Hapus alamat ini?')">@csrf @method('DELETE')<button class="text-rose-700 underline">Hapus</button></form>
                </div>
            </article>
        @empty
            <x-empty-state title="Belum ada alamat" description="Tambahkan alamat pengiriman untuk checkout." :action="'Tambah alamat'" :href="route('account.addresses.create')" />
        @endforelse
    </section>
@endsection
