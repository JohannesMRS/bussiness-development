@section('title', 'Masuk | Bussiness Development')

<x-guest-layout>
    <div class="mb-8">
        <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-ink">Selamat datang kembali</h1>
        <p class="mt-2 text-sm leading-6 text-muted">Masuk untuk berbelanja atau mengelola toko.</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex min-h-11 items-center gap-3 text-sm text-muted">
            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-primary focus:ring-secondary" name="remember">
            <span>Ingat saya</span>
        </label>

        <x-primary-button class="w-full justify-center py-3">Masuk</x-primary-button>
    </form>

    <p class="mt-6 text-sm text-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold underline">Daftar</a></p>

    {{-- <p class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
        Akun seller yang dinonaktifkan tidak dapat masuk. Hubungi admin untuk memeriksa status akun atau mereset kata sandi.
    </p> --}}
</x-guest-layout>
