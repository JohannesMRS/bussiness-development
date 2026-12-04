@extends('layouts.public')

@section('title', __('public.seller.directory_title').'')
@section('meta_description', __('public.seller.directory_lead'))

@section('content')
    <x-page-banner variant="asphalt" :title="__('public.seller.directory_title')">{{ __('public.seller.directory_lead') }}</x-page-banner>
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
