<section class="space-y-5">
    <header>
        <h2 class="font-heading text-xl font-bold text-foreground">{{ __('shop.profile_form.del_title') }}</h2>
        <p class="mt-1 text-sm leading-6 text-muted-foreground">{{ __('shop.profile_form.del_lead') }}</p>
    </header>

    <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">{{ __('shop.profile_form.del_title') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="space-y-5 p-6 sm:p-8">
            @csrf
            @method('delete')
            <div>
                <h3 class="font-heading text-xl font-bold text-foreground">{{ __('shop.profile_form.del_ask') }}</h3>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ __('shop.profile_form.del_warn') }}</p>
            </div>
            <div>
                <x-input-label for="password" :value="__('shop.profile_form.password')" class="sr-only" />
                <x-text-input id="password" name="password" type="password" placeholder="{{ __('shop.profile_form.password') }}" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>
            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('shop.profile_form.cancel') }}</x-secondary-button>
                <x-danger-button>{{ __('shop.profile_form.del_confirm') }}</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
