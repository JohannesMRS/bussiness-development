@extends('layouts.public')

@section('title', '404')
@section('meta_description', __('public.error.not_found_body'))

@section('content')
    <section class="page-container flex min-h-[65svh] flex-col items-center justify-center py-16 text-center">
        <span class="font-heading text-[clamp(6rem,18vw,12rem)] font-extrabold leading-none tracking-tighter text-foreground">404</span>
        <h1 class="mt-4 text-3xl font-bold text-foreground">{{ __('public.error.not_found_title') }}</h1>
        <p class="mt-3 max-w-md text-sm leading-6 text-muted-foreground">{{ __('public.error.not_found_body') }}</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3"><x-button :href="route('catalog.index')">{{ __('public.home.cta') }}</x-button><x-button :href="route('home')" variant="outline">{{ __('public.error.back_home') }}</x-button></div>
    </section>
@endsection
