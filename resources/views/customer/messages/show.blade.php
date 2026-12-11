@extends('layouts.public')

@php($store = $conversation->seller->bussiness_name ?: $conversation->seller->name)

@section('title', __('shop.chat.with', ['name' => $store]))

@push('head')
    <link rel="stylesheet" href="{{ asset('css/klaso-chat.css') }}?v={{ filemtime(public_path('css/klaso-chat.css')) }}">
@endpush

@section('content')
    <x-account-shell :title="$store" :flash="false">
        <x-slot:actions>
            <a href="{{ route('account.messages.index') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold underline-offset-4 hover:underline"><x-icon name="chevron-left" class="h-4 w-4" />{{ __('shop.chat.back') }}</a>
        </x-slot:actions>
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <livewire:chat-thread :conversation="$conversation" />
            </div>
            <aside class="lg:col-span-4">
                @if ($conversation->product)
                    <p class="eyebrow">{{ __('shop.chat.about_product') }}</p>
                    <a href="{{ route('products.show', $conversation->product) }}" class="group mt-3 grid grid-cols-[5rem_1fr] items-center gap-4 border-b-2 border-foreground pb-4">
                        <img src="{{ $conversation->product->cover_image_url }}" alt="" width="80" height="100" class="aspect-[4/5] w-20 bg-muted object-cover">
                        <span class="font-heading font-bold leading-tight group-hover:underline">{{ $conversation->product->title }}</span>
                    </a>
                @endif
                <a href="{{ route('sellers.show', $conversation->seller_id) }}" class="mt-4 inline-flex min-h-11 items-center gap-1 text-sm font-semibold underline-offset-4 hover:underline">{{ __('public.product.view_profile') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
                <p class="mt-4 text-sm leading-6 text-muted-foreground">{{ __('shop.chat.privacy') }}</p>
            </aside>
        </div>
    </x-account-shell>
@endsection
