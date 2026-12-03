@extends('layouts.public')

@php
    $activeCategory = $categories->firstWhere('slug', $filters['category']);
    $activeFilters = collect([$filters['q'], $filters['category'], $filters['brand'], $filters['size'], $filters['color']])->filter(fn ($value) => $value !== '')->count()
        + ($filters['gender'] !== null ? 1 : 0) + ($filters['min_price'] !== null || $filters['max_price'] !== null ? 1 : 0);
@endphp

@section('title', $activeCategory?->name ?? __('public.catalog.title'))
@section('meta_description', __('public.catalog.lead'))

@section('content')
    <div class="page-container pt-8 sm:pt-12" x-data="{ filtersOpen: false }" @keydown.escape.window="filtersOpen = false">
        <header class="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-6">
            <div>
                <p class="eyebrow">{{ __('public.catalog.eyebrow') }}</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-foreground sm:text-5xl">{{ $activeCategory?->name ?? __('public.catalog.title') }}</h1>
                <p class="mt-2 text-sm text-muted-foreground" aria-live="polite">{{ trans_choice('public.catalog.count', $products->total(), ['count' => $products->total()]) }}</p>
            </div>
            <div class="flex w-full items-center gap-2 sm:w-auto">
                <x-button variant="outline" class="flex-1 lg:hidden" @click="filtersOpen = true" aria-controls="catalog-filter-panel" ::aria-expanded="filtersOpen.toString()">
                    <x-icon name="filter" class="h-4 w-4" />
                    {{ $activeFilters > 0 ? trans_choice('public.catalog.filters_active', $activeFilters, ['count' => $activeFilters]) : __('public.catalog.filters') }}
                </x-button>
                <label for="sort" class="sr-only">{{ __('public.catalog.sort_label') }}</label>
                <x-select id="sort" name="sort" form="catalog-sort" class="flex-1 sm:w-48 sm:flex-none" @change="$el.form.submit()">
                    @foreach (['newest', 'price_asc', 'price_desc'] as $item)<option value="{{ $item }}" @selected($filters['sort'] === $item)>{{ __('public.catalog.sort_'.$item) }}</option>@endforeach
                </x-select>
                <form id="catalog-sort" method="GET" action="{{ route('catalog.index') }}">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        @if (is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <noscript><x-button type="submit" variant="outline">{{ __('public.catalog.sort_label') }}</x-button></noscript>
                </form>
            </div>
        </header>

        <div class="grid gap-10 pt-8 lg:grid-cols-[16rem_1fr]">
            {{-- Sidebar on desktop; a full-height drawer on mobile. --}}
            <aside id="catalog-filter-panel" aria-label="{{ __('public.catalog.filters') }}"
                class="hidden lg:block" :class="filtersOpen ? '!block fixed inset-0 z-50 overflow-y-auto bg-background px-4 pt-4 lg:static lg:z-auto lg:p-0' : ''">
                <div class="mb-4 flex items-center justify-between lg:hidden">
                    <h2 class="text-xl font-bold">{{ __('public.catalog.filters') }}</h2>
                    <x-button size="icon" variant="ghost" @click="filtersOpen = false" aria-label="{{ __('public.catalog.close_filters') }}"><x-icon name="close" /></x-button>
                </div>
                @include('partials.catalog.filters')
            </aside>

            <section aria-label="{{ __('public.catalog.results') }}">
                @if ($products->isEmpty())
                    <x-empty-state :title="__('public.common.no_results_title')" :description="__('public.common.no_results_body')">
                        <x-slot:actions>
                            <x-button :href="route('catalog.index')">{{ __('public.catalog.clear_all') }}</x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-12">{{ $products->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
