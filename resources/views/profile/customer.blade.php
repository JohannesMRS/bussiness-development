@extends('layouts.public')

@section('title', __('shop.account.profile'))

@section('content')
    {{-- Customers edit their profile inside the storefront (same shell as orders/addresses); sellers and admins keep the dashboard layout in profile/edit. --}}
    <x-account-shell :title="__('shop.account.profile')" :flash="false">
        <div class="max-w-3xl space-y-6">
            <section class="rounded-lg border border-border bg-card p-5 sm:p-6">@include('profile.partials.update-profile-information-form')</section>
            <section class="rounded-lg border border-border bg-card p-5 sm:p-6">@include('profile.partials.update-password-form')</section>
            @unless ($user->hasStoreApplication())
                <section class="rounded-lg border border-destructive/40 bg-card p-5 sm:p-6">@include('profile.partials.delete-user-form')</section>
            @endunless
        </div>
    </x-account-shell>
@endsection
