<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">Akun</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Profil usaha & akun</h1>
        </div>
    </x-slot>

    <div class="page-container space-y-6 py-8 sm:py-10">
        <section class="dashboard-card"><div class="max-w-3xl">@include('profile.partials.update-profile-information-form')</div></section>
        <section class="dashboard-card"><div class="max-w-3xl">@include('profile.partials.update-password-form')</div></section>
        @if ($user->role !== 'seller')
            <section class="dashboard-card border-destructive/40"><div class="max-w-3xl">@include('profile.partials.delete-user-form')</div></section>
        @endif
    </div>
</x-app-layout>
