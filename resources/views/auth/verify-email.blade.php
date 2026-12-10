@section('title', __('shop.auth.verify_title'))

<x-guest-layout>
    <x-auth-heading :title="__('shop.auth.verify_title')" :lead="__('shop.auth.verify_lead')" />

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-6" :status="__('shop.auth.verify_sent')" />
    @elseif (session('status') == 'verification-email-changed')
        <x-auth-session-status class="mt-6" :status="__('shop.auth.verify_email_changed')" />
    @endif

    <div class="mt-6 border-l-4 border-foreground bg-muted px-4 py-3">
        <p class="text-sm text-muted-foreground">{{ __('shop.auth.verify_sent_to') }}</p>
        <p class="mt-0.5 break-all font-semibold text-foreground">{{ auth()->user()->email }}</p>
    </div>

    <details class="group mt-4" @if ($errors->has('email')) open @endif>
        <summary class="inline-flex min-h-11 cursor-pointer items-center gap-1 text-sm font-semibold text-foreground underline underline-offset-4 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
            {{ __('shop.auth.verify_not_you') }}
        </summary>
        <form method="POST" action="{{ route('verification.email.update') }}" class="mt-3 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <x-input-label for="email" :value="__('shop.auth.verify_new_email')" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" class="w-full" :invalid="$errors->has('email')" error-id="email-error" />
                <x-input-error id="email-error" :messages="$errors->get('email')" />
            </div>
            <x-button type="submit" variant="outline">{{ __('shop.auth.verify_change_submit') }}</x-button>
        </form>
    </details>

    <div class="mt-8 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button type="submit" size="lg">{{ __('shop.auth.verify_resend') }}</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="ghost" size="lg">{{ __('shop.auth.logout') }}</x-button>
        </form>
    </div>
</x-guest-layout>
