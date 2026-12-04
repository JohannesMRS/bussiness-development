@section('title', __('shop.auth.verify_title'))

<x-guest-layout>
    <x-auth-heading :title="__('shop.auth.verify_title')" :lead="__('shop.auth.verify_lead')" />

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-6" :status="__('shop.auth.verify_sent')" />
    @endif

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
