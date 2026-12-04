@section('title', __('shop.auth.confirm_title'))

<x-guest-layout>
    <x-auth-heading :title="__('shop.auth.confirm_title')" :lead="__('shop.auth.confirm_lead')" />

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
