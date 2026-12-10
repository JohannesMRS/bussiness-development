@section('title', __('shop.auth.seller_title'))
@section('stage_word', __('shop.auth.seller_stage'))
@section('auth_width', 'max-w-md xl:max-w-2xl')

<x-guest-layout>
    <x-auth-heading :title="__('shop.auth.seller_title')" :lead="__('shop.auth.seller_lead')" />

    <x-account-type-switch current="seller" />

    @if ($errors->any())
        <div id="error-summary" role="alert" tabindex="-1" class="mt-6 rounded border-2 border-destructive p-4 text-sm" x-data x-init="$el.focus()">
            <p class="font-bold text-destructive">{{ __('shop.auth.error_summary', ['count' => $errors->keys() ? count($errors->keys()) : 0]) }}</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->keys() as $key)
                    <li><a href="#{{ $key }}" class="font-semibold text-foreground underline underline-offset-2">{{ $errors->first($key) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.seller') }}" class="mt-8 space-y-5" novalidate>
        @csrf
        <fieldset class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
            <legend class="col-span-full font-heading text-lg font-bold">{{ __('shop.auth.seller_group_account') }}</legend>
            <div>
                <x-input-label for="name" :value="__('shop.auth.name').' *'" />
                <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" class="w-full" :invalid="$errors->has('name')" error-id="name-error" />
                <x-input-error id="name-error" :messages="$errors->get('name')" />
            </div>
            <div>
                <x-input-label for="email" :value="__('shop.auth.email').' *'" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" inputmode="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
                <x-input-error id="email-error" :messages="$errors->get('email')" />
            </div>
            <div>
                <x-input-label for="password" :value="__('shop.auth.password').' *'" />
                <x-password-input id="password" name="password" required autocomplete="new-password" class="w-full" :invalid="$errors->has('password')" error-id="password-error" />
                <x-input-error id="password-error" :messages="$errors->get('password')" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('shop.auth.password_confirmation').' *'" />
                <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="w-full" :invalid="$errors->has('password_confirmation')" error-id="password_confirmation-error" />
                <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" />
            </div>
        </fieldset>

        <fieldset class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 border-t border-border pt-5">
            <legend class="col-span-full font-heading text-lg font-bold">{{ __('shop.auth.seller_group_store') }}</legend>
            <div>
                <x-input-label for="bussiness_name" :value="__('shop.auth.seller_business_name').' *'" />
                <x-text-input id="bussiness_name" type="text" name="bussiness_name" :value="old('bussiness_name')" required autocomplete="organization" class="w-full" :invalid="$errors->has('bussiness_name')" error-id="bussiness_name-error" />
                <x-input-error id="bussiness_name-error" :messages="$errors->get('bussiness_name')" />
            </div>
            <div>
                <x-input-label for="whatsapp_number" :value="__('shop.auth.seller_whatsapp').' *'" />
                <x-text-input id="whatsapp_number" type="tel" name="whatsapp_number" :value="old('whatsapp_number')" required autocomplete="tel" inputmode="tel" class="w-full" :invalid="$errors->has('whatsapp_number')" error-id="whatsapp_number-error" />
                <p class="mt-1.5 text-sm text-muted-foreground">{{ __('shop.auth.seller_whatsapp_hint') }}</p>
                <x-input-error id="whatsapp_number-error" :messages="$errors->get('whatsapp_number')" />
            </div>
            <div class="col-span-full">
                <x-input-label for="bussiness_description" :value="__('shop.auth.seller_business_description').' *'" />
                <textarea id="bussiness_description" name="bussiness_description" rows="3" required @if ($errors->has('bussiness_description')) aria-invalid="true" aria-describedby="bussiness_description-error" @endif
                    class="w-full rounded border-2 border-border bg-background px-3 py-2 text-base text-foreground focus:border-foreground focus:ring-2 focus:ring-ring">{{ old('bussiness_description') }}</textarea>
                <p class="mt-1.5 text-sm text-muted-foreground">{{ __('shop.auth.seller_business_description_hint') }}</p>
                <x-input-error id="bussiness_description-error" :messages="$errors->get('bussiness_description')" />
            </div>
        </fieldset>

        <p class="text-sm text-muted-foreground">{{ __('shop.auth.seller_steps') }}</p>
        <x-button type="submit" size="lg" class="w-full">{{ __('shop.auth.seller_submit') }}</x-button>
    </form>

    <div class="mt-8 border-t border-border pt-6">
        <p class="text-sm text-muted-foreground">{{ __('shop.auth.has_account') }}</p>
        <x-button :href="route('login')" variant="outline" size="lg" class="mt-3 w-full border-2 border-foreground">{{ __('shop.auth.login_link') }}</x-button>
    </div>
</x-guest-layout>
