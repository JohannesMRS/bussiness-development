@extends('layouts.public')

@section('title', $product->title.' | Bussiness Development')
@section('meta_description', $product->short_description)
@section('og_image', $product->cover_image_url)
@section('canonical', route('products.show', $product))

@section('content')
    <section class="page-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mb-7 flex flex-wrap items-center gap-2 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary">{{ __('public.nav.home') }}</a><span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}" class="hover:text-primary">{{ __('public.nav.catalog') }}</a><span aria-hidden="true">/</span>
            <span class="max-w-[15rem] truncate font-semibold text-ink" aria-current="page">{{ $product->title }}</span>
        </nav>
        <article class="grid gap-8 lg:grid-cols-[1.1fr_.9fr] lg:gap-12">
            <div x-data="{ active: @js($product->cover_image_url) }" class="space-y-3">
                <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-surface shadow-card dark:border-slate-700">
                    <img :src="active" src="{{ $product->cover_image_url }}" alt="{{ $product->title }}" width="960" height="720" fetchpriority="high" class="aspect-[4/3] h-full w-full object-cover">
                </div>
                @if ($product->images->count() > 1)
                    <div class="grid grid-cols-6 gap-2">
                        @foreach ($product->images as $image)
                            <button type="button" @click="active = @js($image->url)" aria-label="Foto {{ $loop->iteration }}">
                                <img src="{{ $image->url }}" alt="" width="120" height="120" loading="lazy" class="aspect-square w-full rounded-xl object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="flex flex-col py-1 sm:py-4">
                <x-badge variant="primary">{{ $product->category->name }}</x-badge>
                <h1 class="mt-4 font-display text-4xl font-bold leading-tight text-ink sm:text-5xl">{{ $product->title }}</h1>
                <p class="mt-4 text-base leading-7 text-muted">{{ $product->short_description }}</p>
                <p class="mt-2 text-sm text-muted">
                    @if ($averageRating !== null)★ {{ number_format($averageRating, 1, ',', '.') }} dari 5 · {{ $reviewCount }} ulasan @else Belum ada ulasan @endif
                </p>
                @if (! auth()->check() || auth()->user()->role === \App\Models\User::ROLE_CUSTOMER)
                    <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="mt-2">
                        @csrf
                        <button class="text-sm font-semibold underline">{{ $isWishlisted ? '♥ Hapus dari wishlist' : '♡ Simpan ke wishlist' }}</button>
                    </form>
                @endif
                <div class="mt-6 inline-flex w-fit flex-col rounded-2xl bg-accent/25 px-5 py-3 text-slate-950">
                    <span class="text-xs font-semibold">{{ __('public.product.price') }}</span>
                    <strong class="font-display text-2xl">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</strong>
                    @if ($product->isOnSale())<s class="text-sm">Rp {{ number_format((int) $product->compare_at_price, 0, ',', '.') }}</s>@endif
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="text-xs text-muted">{{ __('public.product.brand') }}</dt><dd class="font-semibold text-ink">{{ $product->brand?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('public.product.gender') }}</dt><dd class="font-semibold text-ink">{{ $product->gender->label() }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('public.product.material') }}</dt><dd class="font-semibold text-ink">{{ $product->material ?? '-' }}</dd></div>
                </dl>
                <div class="mt-6">
                    <h2 class="text-sm font-bold text-ink">{{ __('public.product.variants') }}</h2>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($product->activeVariants as $variant)
                            <li @class(['rounded-xl border px-3 py-2 text-sm', 'border-slate-300 text-ink dark:border-slate-600' => $variant->isAvailable(), 'border-slate-200 text-muted line-through dark:border-slate-700' => ! $variant->isAvailable()])>
                                {{ $variant->size }} · {{ $variant->color }}
                                <span class="text-xs">({{ $variant->isAvailable() ? __('public.product.stock_left', ['count' => $variant->stock]) : __('public.product.sold_out') }})</span>
                                @if ($variant->price_override)<span class="text-xs"> · Rp {{ number_format($variant->price_override, 0, ',', '.') }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                @if (! auth()->check() || auth()->user()->role === \App\Models\User::ROLE_CUSTOMER)
                    <form method="POST" action="{{ route('cart.items.store') }}" class="mt-6 flex flex-wrap items-end gap-2">
                        @csrf
                        <label class="text-sm">
                            <span class="block text-xs text-muted">Varian</span>
                            <select name="variant_id" required class="form-control">
                                @foreach ($product->activeVariants as $variant)
                                    <option value="{{ $variant->id }}" @disabled(! $variant->isAvailable()) @selected((int) old('variant_id') === $variant->id)>{{ $variant->size }} · {{ $variant->color }}{{ $variant->isAvailable() ? '' : ' (habis)' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm">
                            <span class="block text-xs text-muted">Jumlah</span>
                            <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="{{ config('marketplace.max_quantity_per_item') }}" required class="form-control w-20">
                        </label>
                        <x-primary-button>Tambah ke keranjang</x-primary-button>
                    </form>
                    <x-input-error :messages="$errors->get('variant_id')" class="mt-2" />
                    <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                    @if (session('status'))<p class="mt-2 text-sm text-ink">{{ session('status') }}</p>@endif
                @endif
                @if ($sizeChart = $product->resolvedSizeChart())
                    <details class="mt-4">
                        <summary class="cursor-pointer text-sm font-bold text-ink">{{ __('public.product.size_chart') }}</summary>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead><tr>@foreach ($sizeChart->headers as $header)<th class="border-b border-slate-200 py-1 pe-3 dark:border-slate-700">{{ $header }}</th>@endforeach</tr></thead>
                                <tbody>@foreach ($sizeChart->rows as $row)<tr>@foreach ($row as $cell)<td class="py-1 pe-3 text-muted">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                            </table>
                        </div>
                    </details>
                @endif
                <div class="mt-8 hidden sm:block">
                    @if ($product->whatsapp_url)
                        <x-button :href="$product->whatsapp_url" target="_blank" rel="noopener" class="w-full px-6 py-4 text-base" :aria-label="__('public.product.order_for', ['name' => $product->title])">
                            {{ __('public.product.order_whatsapp') }}
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </x-button>
                    @endif
                </div>
                <div class="mt-8 border-t border-slate-200 pt-6 dark:border-slate-700">
                    <h2 class="font-display text-xl font-bold text-ink">Ulasan pembeli</h2>
                    @forelse ($reviews as $review)
                        <div class="mt-3 text-sm">
                            <p class="font-semibold text-ink">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }} · {{ $review->reviewerName() }}@if ($review->orderItem) <span class="font-normal text-muted">· {{ $review->orderItem->size }}, {{ $review->orderItem->color }}</span>@endif</p>
                            @if ($review->body)<p class="text-muted">{{ $review->body }}</p>@endif
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-muted">Belum ada ulasan. Ulasan hanya bisa ditulis oleh pembeli yang pesanannya sudah selesai.</p>
                    @endforelse
                </div>
                <div class="mt-8 border-t border-slate-200 pt-6 dark:border-slate-700">
                    <h2 class="font-display text-xl font-bold text-ink">{{ __('public.product.seller_info') }}</h2>
                    <div class="mt-4 flex items-start gap-4">
                        @if ($product->seller->avatar_url)
                            <img src="{{ $product->seller->avatar_url }}" alt="{{ __('public.seller.avatar_alt', ['name' => $product->seller->name]) }}" width="56" height="56" loading="lazy" class="h-14 w-14 rounded-2xl object-cover">
                        @else
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 font-bold text-primary dark:text-blue-200" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->seller->bussiness_name ?: $product->seller->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="font-bold text-ink">{{ $product->seller->bussiness_name ?: $product->seller->name }}</p>
                            <p class="mt-1 text-sm text-muted">{{ $product->seller->name }}</p>
                            <a href="{{ route('sellers.show', $product->seller->id) }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-bold text-primary hover:text-secondary dark:text-blue-200">{{ __('public.product.view_profile') }} <span class="ms-2" aria-hidden="true">→</span></a>
                        </div>
                    </div>
                </div>
                <div class="mt-7 border-t border-slate-200 pt-6 dark:border-slate-700">
                    <h2 class="font-display text-xl font-bold text-ink">{{ __('public.product.description') }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-muted">{{ $product->full_description }}</p>
                </div>
            </div>
        </article>
    </section>

    <section class="page-container pb-24 pt-8 sm:pb-16 sm:pt-12" data-reveal>
        <div class="mb-7">
            <span class="eyebrow">{{ __('public.product.related') }}</span>
            <h2 class="mt-4 font-display text-3xl font-bold text-ink">{{ __('public.product.related') }}</h2>
            <p class="mt-2 text-sm text-muted">{{ __('public.product.related_lead') }}</p>
        </div>
        @if ($relatedProducts->isEmpty())
            <x-empty-state :title="__('public.common.empty_products_title')" :description="__('public.common.empty_products_body')" />
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($relatedProducts as $relatedProduct)
                    <x-product-card :product="$relatedProduct" />
                @endforeach
            </div>
        @endif
    </section>

    @if ($product->whatsapp_url)
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-surface/95 p-3 backdrop-blur sm:hidden dark:border-slate-700">
            <div class="page-container"><x-button :href="$product->whatsapp_url" target="_blank" rel="noopener" class="w-full" :aria-label="__('public.product.order_for', ['name' => $product->title])">{{ __('public.product.order_whatsapp') }}</x-button></div>
        </div>
    @endif
@endsection
