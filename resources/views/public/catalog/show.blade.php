@extends('layouts.public')

@section('title', $product->title)
@section('meta_description', $product->short_description)
@section('og_image', $product->cover_image_url)
@section('canonical', route('products.show', $product))

@section('content')
    <div class="page-container py-6 sm:py-10">
        <nav aria-label="Breadcrumb" class="mb-6">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground">
                <li><a href="{{ route('home') }}" class="hover:text-foreground">{{ __('public.nav.home') }}</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                <li><a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover:text-foreground">{{ $product->category->name }}</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                <li class="max-w-[16rem] truncate font-medium text-foreground" aria-current="page">{{ $product->title }}</li>
            </ol>
        </nav>

        <article class="grid gap-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-14">
            @include('partials.product.gallery')
            @include('partials.product.purchase-panel')
        </article>

        <div class="mt-16">
            @include('partials.product.reviews')
        </div>

        @if ($relatedProducts->isNotEmpty())
            <section class="mt-16 border-t border-border pt-10" aria-labelledby="related-heading">
                <x-section-heading id="related-heading" :title="__('public.product.related')" />
                <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
                    @foreach ($relatedProducts as $relatedProduct)
                        <x-product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
