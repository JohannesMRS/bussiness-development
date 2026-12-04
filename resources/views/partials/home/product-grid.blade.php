@if ($products->isEmpty())
    <x-empty-state class="mt-6" :title="__('public.common.empty_products_title')" :description="__('public.common.empty_products_body')" />
@else
    <div data-reveal class="mt-6 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($products as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
@endif
