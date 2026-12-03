{{-- Not routed: public password reset is disabled (admins reset passwords). Kept styled in case it is re-enabled. --}}
@section('title', __('shop.auth.reset_title'))

<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ __('shop.auth.reset_title') }}</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-input-label for="email" :value="__('shop.auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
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

        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.reset_submit') }}</x-button>
    </form>
</x-guest-layout>
