@if ($products->isEmpty())
    <x-empty-state class="mt-6" :title="__('public.common.empty_products_title')" :description="__('public.common.empty_products_body')" />
@else
    @php
        $layout = $layout ?? 'grid';
        $collageAspects = ['aspect-[4/5]', 'aspect-[5/4]', 'aspect-[3/4]', 'aspect-[4/5]'];
        $collageColumns = $layout === 'collage'
            ? $products->values()
                ->map(fn ($product, $index): array => ['product' => $product, 'index' => $index])
                ->groupBy(fn (array $item): int => $item['index'] % 3)
            : collect();
    @endphp
    @if ($layout === 'collage')
        <div data-product-collage data-reveal class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-3">
            @foreach ($collageColumns as $column)
                <div class="flex flex-col gap-8">
                    @foreach ($column as $item)
                        <x-product-card :product="$item['product']" :media-aspect="$collageAspects[$item['index'] % count($collageAspects)]" />
                    @endforeach
                </div>
            @endforeach
        </div>
    @else
        <div data-reveal class="mt-6 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
@endif
