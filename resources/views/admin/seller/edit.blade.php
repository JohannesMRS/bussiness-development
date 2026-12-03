<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">Manajemen seller</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Edit {{ $seller->name }}</h1>
        </div>
    </x-slot>
    <div class="page-container max-w-4xl space-y-6 py-8 sm:py-10">
        @if (session('success'))
            <p role="status" class="rounded-lg border border-success/40 bg-success/10 px-4 py-3 text-sm font-semibold text-foreground">{{ session('success') }}</p>
        @endif
        <form method="POST" action="{{ route('admin.seller.update', $seller) }}" class="dashboard-card grid gap-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <div>
                <label for="name" class="mb-2 block text-sm font-semibold text-foreground">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name', $seller->name) }}" required class="form-control">
                @error('name')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-foreground">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $seller->email) }}" required class="form-control">
                @error('email')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div>
                <label for="whatsapp_number" class="mb-2 block text-sm font-semibold text-foreground">Nomor WhatsApp</label>
                <input id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $seller->whatsapp_number) }}" required class="form-control">
                @error('whatsapp_number')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div>
                <label for="bussiness_name" class="mb-2 block text-sm font-semibold text-foreground">Nama usaha</label>
                <input id="bussiness_name" name="bussiness_name" value="{{ old('bussiness_name', $seller->bussiness_name) }}" required class="form-control">
                @error('bussiness_name')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div>
                <label for="avatar_url" class="mb-2 block text-sm font-semibold text-foreground">URL avatar</label>
                <input id="avatar_url" name="avatar_url" type="url" value="{{ old('avatar_url', $seller->avatar_url) }}" class="form-control">
                @error('avatar_url')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="bussiness_description" class="mb-2 block text-sm font-semibold text-foreground">Deskripsi usaha</label>
                <textarea id="bussiness_description" name="bussiness_description" rows="4" required class="form-control">{{ old('bussiness_description', $seller->bussiness_description) }}</textarea>
                @error('bussiness_description')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div class="flex justify-end border-t border-border pt-5 sm:col-span-2"><x-button type="submit">Simpan profil</x-button></div>
        </form>
        <form method="POST" action="{{ route('admin.seller.password', $seller) }}" class="dashboard-card grid gap-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <div class="sm:col-span-2"><h2 class="font-heading text-xl font-bold text-foreground">Reset password</h2><p class="mt-1 text-sm text-muted-foreground">Atur kata sandi baru untuk akun ini.</p></div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-foreground">Password baru</label>
                <input id="password" name="password" type="password" required class="form-control">
                @error('password')<x-input-error :messages="[$message]" />@enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-foreground">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="form-control">
            </div>
            <div class="flex justify-end border-t border-border pt-5 sm:col-span-2"><x-button type="submit">Reset password</x-button></div>
        </form>
    </div>
</x-app-layout>