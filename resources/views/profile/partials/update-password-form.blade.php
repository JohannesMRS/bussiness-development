<section>
    <header>
        <h2 class="font-heading text-xl font-bold text-foreground">{{ __('shop.profile_form.pw_title') }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('shop.profile_form.pw_lead') }}</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
        @csrf
        @method('put')
        <div class="sm:col-span-2">
            <x-input-label for="update_password_current_password" :value="__('shop.profile_form.pw_current')" />
            <x-password-input id="update_password_current_password" name="current_password" autocomplete="current-password" class="w-full" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>
        <div>
            <x-input-label for="update_password_password" :value="__('shop.profile_form.pw_new')" />
            <x-password-input id="update_password_password" name="password" autocomplete="new-password" class="w-full" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>
        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('shop.profile_form.pw_confirm')" />
            <x-password-input id="update_password_password_confirmation" name="password_confirmation" autocomplete="new-password" class="w-full" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>
        <div class="flex items-center gap-4 border-t border-border pt-5 sm:col-span-2">
            <x-primary-button>{{ __('shop.profile_form.pw_save') }}</x-primary-button>
            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm font-semibold text-success">{{ __('shop.profile_form.pw_saved') }}</p>
            @endif
        </div>
    </form>
</section>
