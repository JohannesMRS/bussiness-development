@extends('layouts.public')

@section('title', __('public.seller.directory_title').'')
@section('meta_description', __('public.seller.directory_lead'))

@section('content')
    <section>
        <div class="page-container pb-8 pt-12 sm:pt-16">
            <p class="eyebrow">{{ __('public.seller.directory_eyebrow') }}</p>
            <h1 class="mt-3 text-4xl font-bold tracking-tight text-foreground sm:text-5xl">{{ __('public.seller.directory_title') }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-muted-foreground sm:text-base">{{ __('public.seller.directory_lead') }}</p>
        </div>
    </section>
    <section class="page-container pb-16 sm:pb-20">
        @if ($sellers->isEmpty())
            <x-empty-state :title="__('public.seller.empty_title')" :description="__('public.seller.empty_body')" />
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($sellers as $seller)
                    <x-seller-card :seller="$seller" />
                @endforeach
            </div>
            <div class="mt-10">{{ $sellers->links() }}</div>
        @endif
    </section>
@endsection
