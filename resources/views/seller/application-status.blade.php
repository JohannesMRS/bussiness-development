@php($rejected = $seller->seller_status === \App\Models\User::SELLER_REJECTED)
@section('title', $rejected ? __('shop.auth.rejected_title') : __('shop.auth.pending_title'))
@section('stage_word', __('shop.auth.pending_stage'))

<x-guest-layout>
    <x-auth-heading :title="$rejected ? __('shop.auth.rejected_title') : __('shop.auth.pending_title')" :lead="$rejected ? __('shop.auth.rejected_lead') : __('shop.auth.pending_lead')" />

    <div role="status" class="mt-8 space-y-5">
        <dl class="rounded border-2 border-foreground p-4">
            <dt class="text-xs font-bold uppercase tracking-wider text-muted-foreground">{{ __('shop.auth.pending_store') }}</dt>
            <dd class="mt-1 font-heading text-xl font-bold">{{ $seller->bussiness_name }}</dd>
            @if ($rejected)
                <dt class="mt-4 text-xs font-bold uppercase tracking-wider text-muted-foreground">{{ __('shop.auth.rejected_reason') }}</dt>
                <dd class="mt-1 text-sm">{{ $seller->seller_rejection_reason }}</dd>
            @endif
        </dl>
        <p class="text-sm text-muted-foreground">{{ $rejected ? __('shop.auth.rejected_next') : __('shop.auth.pending_next') }}</p>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-8 border-t border-border pt-6">
        @csrf
        <x-button type="submit" variant="outline" size="lg" class="w-full border-2 border-foreground">{{ __('shop.auth.logout') }}</x-button>
    </form>
</x-guest-layout>
