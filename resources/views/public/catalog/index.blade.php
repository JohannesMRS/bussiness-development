@extends('layouts.public')

@section('title', __('public.catalog.title').' | Bussiness Development')
@section('meta_description', __('public.catalog.lead'))

@section('content')
    <section class="bg-hero-glow">
        <div class="page-container pb-10 pt-14 sm:pb-14 sm:pt-20">
            <span class="eyebrow">{{ __('public.catalog.eyebrow') }}</span>
            <h1 class="mt-4 font-display text-4xl font-bold tracking-tight text-ink sm:text-5xl">{{ __('public.catalog.title') }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-muted sm:text-base">{{ __('public.catalog.lead') }}</p>
        </div>
    </section>

    <section class="page-container pb-16 sm:pb-20">
        <form method="GET" action="{{ route('catalog.index') }}" class="-mt-3 rounded-3xl border border-slate-200 bg-surface p-4 shadow-soft sm:p-6 dark:border-slate-700">
            <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr_1fr_auto] lg:items-end">
                <div>
                    <label for="q" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.search_label') }}</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('public.catalog.search_placeholder') }}" class="form-control">
                </div>
                <div>
                    <label for="category" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.category_label') }}</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">{{ __('public.catalog.all_categories') }}</option>
                        @foreach ($categories as $item)
                            <option value="{{ $item->slug }}" @selected($categorySlug === $item->slug)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap gap-2 lg:flex-nowrap">
                    <x-button type="submit" class="w-full px-5 lg:w-auto">{{ __('public.catalog.filter') }}</x-button>
                    @if (request()->hasAny(['q', 'category', 'brand', 'gender', 'size', 'color', 'min_price', 'max_price', 'sort']))
                        <x-button :href="route('catalog.index')" variant="secondary" class="w-full px-5 lg:w-auto">{{ __('public.catalog.clear') }}</x-button>
                    @endif
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-3 lg:grid-cols-7">
                <div>
                    <label for="brand" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.brand_label') }}</label>
                    <select id="brand" name="brand" class="form-control">
                        <option value="">{{ __('public.catalog.all') }}</option>
                        @foreach ($brands as $item)<option value="{{ $item->slug }}" @selected($filters['brand'] === $item->slug)>{{ $item->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="gender" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.gender_label') }}</label>
                    <select id="gender" name="gender" class="form-control">
                        <option value="">{{ __('public.catalog.all') }}</option>
                        @foreach ($genders as $item)<option value="{{ $item->value }}" @selected($filters['gender'] === $item)>{{ $item->label() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="size" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.size_label') }}</label>
                    <select id="size" name="size" class="form-control">
                        <option value="">{{ __('public.catalog.all') }}</option>
                        @foreach ($sizes as $item)<option value="{{ $item }}" @selected($filters['size'] === $item)>{{ $item }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="color" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.color_label') }}</label>
                    <select id="color" name="color" class="form-control">
                        <option value="">{{ __('public.catalog.all') }}</option>
                        @foreach ($colors as $item)<option value="{{ $item }}" @selected($filters['color'] === $item)>{{ $item }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="min_price" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.min_price_label') }}</label>
                    <input id="min_price" name="min_price" type="number" min="0" value="{{ $filters['min_price'] }}" class="form-control">
                </div>
                <div>
                    <label for="max_price" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.max_price_label') }}</label>
                    <input id="max_price" name="max_price" type="number" min="0" value="{{ $filters['max_price'] }}" class="form-control">
                </div>
                <div>
                    <label for="sort" class="mb-2 block text-sm font-bold text-ink">{{ __('public.catalog.sort_label') }}</label>
                    <select id="sort" name="sort" class="form-control">
                        @foreach (['newest', 'price_asc', 'price_desc'] as $item)<option value="{{ $item }}" @selected($filters['sort'] === $item)>{{ __('public.catalog.sort_'.$item) }}</option>@endforeach
                    </select>
                </div>
            </div>
        </form>

        <div class="mb-6 mt-10 flex items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-2xl font-bold text-ink">{{ __('public.catalog.results') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ trans_choice('public.seller.products_count', $products->total(), ['count' => $products->total()]) }}</p>
            </div>
        </div>

        @if ($products->isEmpty())
            <x-empty-state :title="__('public.common.no_results_title')" :description="__('public.common.no_results_body')" :action="__('public.catalog.clear')" :href="route('catalog.index')" />
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-10">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
