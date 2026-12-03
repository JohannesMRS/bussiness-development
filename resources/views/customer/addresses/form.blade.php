@extends('layouts.public')

@section('title', $address ? __('shop.account.edit_address') : __('shop.account.add_address'))

@section('content')
    <x-account-shell :title="$address ? __('shop.account.edit_address') : __('shop.account.add_address')">
        <form method="POST" action="{{ $address ? route('account.addresses.update', $address->id) : route('account.addresses.store', request()->only('next')) }}" class="grid max-w-2xl gap-5 rounded-lg border border-border bg-card p-5 sm:grid-cols-2 sm:p-6">
            @csrf
            @if ($address) @method('PUT') @endif
            <div>
                <x-input-label for="label" :value="__('shop.account.label')" required />
                <x-text-input id="label" name="label" :value="old('label', $address?->label)" required maxlength="50" class="mt-1 w-full" :invalid="$errors->has('label')" error-id="label-error" />
                <x-input-error id="label-error" :messages="$errors->get('label')" />
            </div>
            <div>
                <x-input-label for="recipient_name" :value="__('shop.account.recipient')" required />
                <x-text-input id="recipient_name" name="recipient_name" :value="old('recipient_name', $address?->recipient_name ?? auth()->user()->name)" required autocomplete="name" class="mt-1 w-full" :invalid="$errors->has('recipient_name')" error-id="recipient_name-error" />
                <x-input-error id="recipient_name-error" :messages="$errors->get('recipient_name')" />
            </div>
            <div>
                <x-input-label for="phone" :value="__('shop.account.phone')" required />
                <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $address?->phone)" required autocomplete="tel" inputmode="tel" placeholder="08…" class="mt-1 w-full" :invalid="$errors->has('phone')" error-id="phone-error" />
                <x-input-error id="phone-error" :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label for="postal_code" :value="__('shop.account.postal_code')" />
                <x-text-input id="postal_code" name="postal_code" :value="old('postal_code', $address?->postal_code)" inputmode="numeric" autocomplete="postal-code" maxlength="6" class="mt-1 w-full" :invalid="$errors->has('postal_code')" error-id="postal_code-error" />
                <x-input-error id="postal_code-error" :messages="$errors->get('postal_code')" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label :value="__('shop.account.area')" required />
                <div class="mt-1">
                    @include('partials.destination-picker', ['idName' => 'destination_id', 'labelName' => 'destination_label', 'idValue' => old('destination_id', $address?->destination_id), 'labelValue' => old('destination_label', $address?->destination_label)])
                </div>
                <x-input-error :messages="$errors->get('destination_id')" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="street" :value="__('shop.account.street')" required />
                <x-textarea id="street" name="street" rows="3" required autocomplete="street-address" class="mt-1 w-full" :invalid="$errors->has('street')">{{ old('street', $address?->street) }}</x-textarea>
                <x-input-error :messages="$errors->get('street')" />
            </div>
            <label class="flex min-h-11 items-center gap-3 text-sm text-foreground sm:col-span-2">
                <input type="hidden" name="is_default" value="0">
                <input type="checkbox" name="is_default" value="1" class="h-4 w-4 rounded border-input text-primary focus:ring-ring" @checked(old('is_default', $address?->is_default))>
                {{ __('shop.account.make_default') }}
            </label>
            <div class="sm:col-span-2"><x-button type="submit">{{ __('shop.account.save_address') }}</x-button></div>
        </form>
    </x-account-shell>
@endsection
