@section('title', __('shop.auth.register_title'))

<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ __('shop.auth.register_title') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ __('shop.auth.register_lead') }}</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="name" :value="__('shop.auth.name')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" class="w-full" :invalid="$errors->has('name')" error-id="name-error" />
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('shop.auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" inputmode="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('shop.auth.password')" />
            <x-password-input id="password" name="password" required autocomplete="new-password" class="w-full" :invalid="$errors->has('password')" error-id="password-error" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('shop.auth.password_confirmation')" />
            <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="w-full" :invalid="$errors->has('password_confirmation')" error-id="password_confirmation-error" />
            <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>

        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.register_submit') }}</x-button>
    </form>

    <p class="mt-8 text-sm text-muted-foreground">{{ __('shop.auth.has_account') }} <a href="{{ route('login') }}" class="font-semibold text-foreground underline underline-offset-4">{{ __('shop.auth.login_link') }}</a></p>
</x-guest-layout>
