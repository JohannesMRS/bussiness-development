@extends('layouts.public')

@section('title', ($seller->bussiness_name ?: $seller->name).'')
@section('meta_description', $seller->bussiness_description ?: __('public.seller.business'))

@section('content')
    <section class="page-container pt-8 sm:pt-12">
        <a href="{{ route('sellers.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-muted-foreground hover:text-foreground"><x-icon name="chevron-left" class="h-4 w-4" />{{ __('public.nav.sellers') }}</a>
        <div class="mt-4 flex flex-col gap-6 border-b border-border pb-10 sm:flex-row sm:items-center">
            @if ($seller->avatar_url)
                <img src="{{ $seller->avatar_url }}" alt="{{ __('public.seller.avatar_alt', ['name' => $seller->bussiness_name ?: $seller->name]) }}" width="112" height="112" loading="lazy" class="h-24 w-24 shrink-0 rounded-full object-cover sm:h-28 sm:w-28">
            @else
                <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-secondary font-heading text-4xl font-bold text-secondary-foreground sm:h-28 sm:w-28" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($seller->bussiness_name ?: $seller->name, 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="eyebrow">{{ __('public.seller.business') }}</p>
                <h1 class="mt-2 break-words text-3xl font-bold tracking-tight text-foreground sm:text-4xl">{{ $seller->bussiness_name ?: $seller->name }}</h1>
                @if ($seller->bussiness_description)
                    <p class="mt-3 max-w-2xl leading-7 text-muted-foreground">{{ $seller->bussiness_description }}</p>
                @endif
            </div>
            @if ($seller->whatsapp_url)
                <x-button :href="$seller->whatsapp_url" target="_blank" rel="noopener" variant="outline" class="shrink-0">{{ __('public.seller.contact') }}</x-button>
            @endif
        </div>
    </section>

    <section class="page-container py-12 sm:py-16">
        <x-section-heading class="mb-6" :eyebrow="trans_choice('public.seller.products_count', $products->total(), ['count' => $products->total()])" :title="__('public.seller.products_heading')" />
        @if ($products->isEmpty())
            <x-empty-state :title="__('public.common.empty_products_title')" :description="__('public.common.empty_products_body')" />
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-10">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
