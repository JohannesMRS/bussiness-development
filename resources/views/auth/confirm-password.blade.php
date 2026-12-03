@section('title', __('shop.auth.confirm_title'))

<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ __('shop.auth.confirm_title') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ __('shop.auth.confirm_lead') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="password" :value="__('shop.auth.password')" />
            <x-password-input id="password" name="password" required autofocus autocomplete="current-password" class="w-full" :invalid="$errors->has('password')" error-id="password-error" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.confirm_submit') }}</x-button>
    </form>
</x-guest-layout>
