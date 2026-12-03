{{-- Not routed: public password reset is disabled (admins reset passwords). Kept styled in case it is re-enabled. --}}
@section('title', __('shop.auth.forgot_title'))

<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ __('shop.auth.forgot_title') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ __('shop.auth.forgot_lead') }}</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('shop.auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.forgot_submit') }}</x-button>
    </form>
</x-guest-layout>
