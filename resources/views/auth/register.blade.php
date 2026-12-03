@section('title', 'Daftar Akun | Bussiness Development')

<x-guest-layout>
    <div class="mb-8">
        <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-ink">Buat akun</h1>
        <p class="mt-2 text-sm leading-6 text-muted">Daftar untuk menyimpan keranjang, checkout, dan melacak pesanan.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full justify-center py-3">Daftar</x-primary-button>
    </form>

    <p class="mt-6 text-sm text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold underline">Masuk</a></p>
</x-guest-layout>
