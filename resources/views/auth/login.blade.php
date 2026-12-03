@section('title', __('shop.auth.login_title'))

<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ __('shop.auth.login_title') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ __('shop.auth.login_lead') }}</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('shop.auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" inputmode="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('shop.auth.password')" />
            <x-password-input id="password" name="password" required autocomplete="current-password" class="w-full" :invalid="$errors->has('password')" error-id="password-error" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex min-h-11 items-center gap-3 text-sm text-foreground">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-input text-primary focus:ring-ring">
            {{ __('shop.auth.remember') }}
        </label>

        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.login_submit') }}</x-button>
    </form>

    <p class="mt-8 text-sm text-muted-foreground">{{ __('shop.auth.no_account') }} <a href="{{ route('register') }}" class="font-semibold text-foreground underline underline-offset-4">{{ __('shop.auth.register_link') }}</a></p>
</x-guest-layout>
