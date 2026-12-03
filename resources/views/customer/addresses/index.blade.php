@extends('layouts.public')

@section('title', __('shop.account.addresses_title'))

@section('content')
    <x-account-shell :title="__('shop.account.addresses_title')">
        <x-slot:actions>
            <x-button :href="route('account.addresses.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('shop.account.add_address') }}
            </x-button>
        </x-slot:actions>

        @if ($addresses->isEmpty())
            <x-empty-state :title="__('shop.account.addresses_empty_title')" :description="__('shop.account.addresses_empty_body')" :action="__('shop.account.add_address')" :href="route('account.addresses.create')" />
        @else
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach ($addresses as $address)
                    <li class="flex flex-col rounded-lg border border-border bg-card p-5 text-sm">
                        <p class="flex items-center gap-2 font-semibold text-foreground">
                            {{ $address->label }}
                            @if ($address->is_default)<x-badge variant="primary">{{ __('shop.account.default') }}</x-badge>@endif
                        </p>
                        <p class="mt-2 text-foreground">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                        <p class="mt-1 leading-6 text-muted-foreground">{{ $address->street }}, {{ $address->destination_label }} {{ $address->postal_code }}</p>
                        <div class="mt-auto flex gap-2 pt-4">
                            <x-button :href="route('account.addresses.edit', $address->id)" variant="outline" size="sm" class="min-h-11">{{ __('shop.account.edit') }}</x-button>
                            <form method="POST" action="{{ route('account.addresses.destroy', $address->id) }}" x-data x-on:submit="if (! confirm(@js(__('shop.account.delete_confirm')))) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" class="min-h-11 text-destructive">
                                    <x-icon name="trash" class="h-4 w-4" />
                                    {{ __('shop.account.delete') }}
                                </x-button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-account-shell>
@endsection
