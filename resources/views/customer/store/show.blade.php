@extends('layouts.public')

@section('title', __('shop.store_apply.title'))

@section('content')
    <x-account-shell :title="__('shop.store_apply.title')">
        @php($status = $user->seller_status)

        @if ($status === \App\Models\User::SELLER_APPROVED)
            <section class="grid gap-8 border-t-[6px] border-foreground pt-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <p class="eyebrow">{{ __('shop.store_apply.approved_eyebrow') }}</p>
                    <h2 class="mt-2 font-display text-[clamp(2.25rem,5vw,4rem)] leading-[0.9]">{{ $user->bussiness_name }}</h2>
                    <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('shop.store_apply.approved_body') }}</p>
                </div>
                <div class="lg:col-span-4 lg:col-start-9 lg:self-end">
                    <x-button :href="route('filament.seller.pages.dashboard')" size="lg" class="w-full">{{ __('shop.store_apply.open_panel') }}<x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                </div>
            </section>
        @elseif ($status === \App\Models\User::SELLER_PENDING)
            <section class="grid gap-8 border-t-[6px] border-foreground pt-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <h2 class="font-display text-[clamp(2.25rem,5vw,4rem)] leading-[0.9]">{{ __('shop.store_apply.pending_title') }}</h2>
                    <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('shop.store_apply.pending_body') }}</p>
                </div>
                <dl class="grid content-start gap-4 lg:col-span-4 lg:col-start-9">
                    <div class="border-t-2 border-foreground pt-3"><dt class="text-sm text-muted-foreground">{{ __('shop.auth.seller_business_name') }}</dt><dd class="font-semibold">{{ $user->bussiness_name }}</dd></div>
                    <div class="border-t-2 border-foreground pt-3"><dt class="text-sm text-muted-foreground">{{ __('shop.auth.seller_whatsapp') }}</dt><dd class="font-semibold tabular-nums">{{ $user->whatsapp_number }}</dd></div>
                </dl>
            </section>
        @else
            <section class="grid gap-10 border-t-[6px] border-foreground pt-6 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <h2 class="font-display text-[clamp(2.25rem,5vw,4rem)] leading-[0.9]">{{ __('shop.store_apply.heading') }}</h2>
                    <p class="mt-4 max-w-prose leading-7 text-muted-foreground">{{ __('shop.store_apply.lead') }}</p>
                    <ol class="mt-6 grid gap-0">
                        @foreach ([1, 2, 3] as $step)
                            <li class="flex gap-4 border-t-2 border-foreground py-3"><span class="font-display text-2xl tabular-nums" aria-hidden="true">0{{ $step }}</span><span class="leading-7">{{ __('shop.store_apply.step_'.$step) }}</span></li>
                        @endforeach
                    </ol>
                </div>

                <div class="lg:col-span-6 lg:col-start-7">
                    @if ($status === \App\Models\User::SELLER_REJECTED)
                        <div role="status" class="mb-6 border-s-[6px] border-destructive bg-muted px-5 py-4">
                            <p class="font-semibold">{{ __('shop.store_apply.rejected_title') }}</p>
                            @if ($user->seller_rejection_reason)
                                <p class="mt-1 leading-7">{{ __('shop.store_apply.rejected_reason') }} {{ $user->seller_rejection_reason }}</p>
                            @endif
                            <p class="mt-1 text-sm text-muted-foreground">{{ __('shop.store_apply.rejected_again') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('account.store.apply') }}" class="grid gap-5">
                        @csrf
                        <div>
                            <x-input-label for="bussiness_name" :value="__('shop.auth.seller_business_name').' *'" />
                            <x-text-input id="bussiness_name" type="text" name="bussiness_name" :value="old('bussiness_name', $user->bussiness_name)" required autocomplete="organization" class="w-full" :invalid="$errors->has('bussiness_name')" error-id="bussiness_name-error" />
                            <x-input-error id="bussiness_name-error" :messages="$errors->get('bussiness_name')" />
                        </div>
                        <div>
                            <x-input-label for="whatsapp_number" :value="__('shop.auth.seller_whatsapp').' *'" />
                            <x-text-input id="whatsapp_number" type="tel" name="whatsapp_number" :value="old('whatsapp_number', $user->whatsapp_number)" required autocomplete="tel" inputmode="tel" class="w-full" :invalid="$errors->has('whatsapp_number')" error-id="whatsapp_number-error" />
                            <p class="mt-1.5 text-sm text-muted-foreground">{{ __('shop.auth.seller_whatsapp_hint') }}</p>
                            <x-input-error id="whatsapp_number-error" :messages="$errors->get('whatsapp_number')" />
                        </div>
                        <div>
                            <x-input-label for="bussiness_description" :value="__('shop.auth.seller_business_description').' *'" />
                            <textarea id="bussiness_description" name="bussiness_description" rows="4" required @if ($errors->has('bussiness_description')) aria-invalid="true" aria-describedby="bussiness_description-error" @endif
                                class="w-full rounded border-2 border-border bg-background px-3 py-2 text-base text-foreground focus:border-foreground focus:ring-2 focus:ring-ring">{{ old('bussiness_description', $user->bussiness_description) }}</textarea>
                            <p class="mt-1.5 text-sm text-muted-foreground">{{ __('shop.auth.seller_business_description_hint') }}</p>
                            <x-input-error id="bussiness_description-error" :messages="$errors->get('bussiness_description')" />
                        </div>
                        <div><x-button type="submit" size="lg">{{ __('shop.store_apply.submit') }}</x-button></div>
                    </form>
                </div>
            </section>
        @endif
    </x-account-shell>
@endsection
