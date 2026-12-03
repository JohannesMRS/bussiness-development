@extends('layouts.public')

@section('title', ($address ? 'Ubah alamat' : 'Tambah alamat').' | Bussiness Development')

@section('content')
    <section class="page-container max-w-2xl space-y-6 py-8">
        @include('customer.partials.account-nav')
        <h1 class="font-display text-3xl font-bold text-ink">{{ $address ? 'Ubah alamat' : 'Tambah alamat' }}</h1>
        @if (session('status'))<p class="text-sm text-ink">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ $address ? route('account.addresses.update', $address->id) : route('account.addresses.store', request()->only('next')) }}" class="grid gap-4">
            @csrf
            @if ($address) @method('PUT') @endif
            <div>
                <x-input-label for="label" value="Label (Rumah, Kos, Kantor)" />
                <x-text-input id="label" name="label" :value="old('label', $address?->label)" required maxlength="50" />
                <x-input-error :messages="$errors->get('label')" />
            </div>
            <div>
                <x-input-label for="recipient_name" value="Nama penerima" />
                <x-text-input id="recipient_name" name="recipient_name" :value="old('recipient_name', $address?->recipient_name ?? auth()->user()->name)" required />
                <x-input-error :messages="$errors->get('recipient_name')" />
            </div>
            <div>
                <x-input-label for="phone" value="Nomor HP" />
                <x-text-input id="phone" name="phone" :value="old('phone', $address?->phone)" required placeholder="08..." />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label value="Kecamatan / kota" />
                @include('partials.destination-picker', ['idName' => 'destination_id', 'labelName' => 'destination_label', 'idValue' => old('destination_id', $address?->destination_id), 'labelValue' => old('destination_label', $address?->destination_label)])
                <x-input-error :messages="$errors->get('destination_id')" />
            </div>
            <div>
                <x-input-label for="street" value="Alamat lengkap (jalan, nomor, RT/RW, patokan)" />
                <textarea id="street" name="street" rows="3" required class="form-control">{{ old('street', $address?->street) }}</textarea>
                <x-input-error :messages="$errors->get('street')" />
            </div>
            <div>
                <x-input-label for="postal_code" value="Kode pos" />
                <x-text-input id="postal_code" name="postal_code" :value="old('postal_code', $address?->postal_code)" inputmode="numeric" maxlength="6" />
                <x-input-error :messages="$errors->get('postal_code')" />
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default))> Jadikan alamat utama</label>
            <div><x-primary-button>Simpan alamat</x-primary-button></div>
        </form>
    </section>
@endsection
