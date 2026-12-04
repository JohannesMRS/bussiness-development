@extends('layouts.public')

@section('title', '404')
@section('meta_description', __('public.error.not_found_body'))

@section('content')
    <x-page-banner variant="lime" :title="__('public.error.not_found_title')" echo="404">
        {{ __('public.error.not_found_body') }}
    </x-page-banner>
    <section class="page-container py-10">
        <div class="flex flex-wrap gap-3"><x-button :href="route('catalog.index')">{{ __('public.home.cta') }}</x-button><x-button :href="route('home')" variant="outline">{{ __('public.error.back_home') }}</x-button></div>
    </section>
@endsection
