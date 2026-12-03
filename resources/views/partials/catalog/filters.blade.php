{{-- Catalogue filters: one form, shown as a sidebar on desktop and as a drawer on mobile (no duplicated IDs). --}}
@php
    $chip = 'inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-md border border-input bg-card px-3 text-sm font-medium text-foreground transition-colors duration-150 hover:border-foreground peer-checked:border-foreground peer-checked:bg-foreground peer-checked:text-background peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2';
    $legend = 'mb-3 text-xs font-semibold uppercase tracking-[0.14em] text-muted-foreground';
@endphp
<form id="catalog-filters" method="GET" action="{{ route('catalog.index') }}" class="grid gap-7">
    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

    <div>
        <label for="q" class="{{ $legend }} block">{{ __('public.catalog.search_in_results') }}</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('public.catalog.search_placeholder') }}" class="form-control">
    </div>

    <fieldset>
        <legend class="{{ $legend }}">{{ __('public.catalog.category_label') }}</legend>
        <div class="flex flex-wrap gap-2">
            @foreach ([['', __('public.catalog.all_categories')], ...$categories->map(fn ($item) => [$item->slug, $item->name])] as [$value, $label])
                <label><input type="radio" name="category" value="{{ $value }}" @checked($filters['category'] === $value) class="peer sr-only"><span class="{{ $chip }}">{{ $label }}</span></label>
            @endforeach
        </div>
    </fieldset>

    @if ($sizes->isNotEmpty())
        <fieldset>
            <legend class="{{ $legend }}">{{ __('public.catalog.size_label') }}</legend>
            <div class="flex flex-wrap gap-2">
                <label><input type="radio" name="size" value="" @checked($filters['size'] === '') class="peer sr-only"><span class="{{ $chip }}">{{ __('public.catalog.all') }}</span></label>
                @foreach ($sizes as $item)
                    <label><input type="radio" name="size" value="{{ $item }}" @checked($filters['size'] === $item) class="peer sr-only"><span class="{{ $chip }} tabular-nums">{{ $item }}</span></label>
                @endforeach
            </div>
        </fieldset>
    @endif

    @if ($colors->isNotEmpty())
        <fieldset>
            <legend class="{{ $legend }}">{{ __('public.catalog.color_label') }}</legend>
            <div class="flex flex-wrap gap-2">
                <label><input type="radio" name="color" value="" @checked($filters['color'] === '') class="peer sr-only"><span class="{{ $chip }}">{{ __('public.catalog.all') }}</span></label>
                @foreach ($colors as $item)
                    <label><input type="radio" name="color" value="{{ $item->color }}" @checked($filters['color'] === $item->color) class="peer sr-only"><span class="{{ $chip }}"><x-swatch :hex="$item->color_hex" :label="$item->color" size="sm" /><span aria-hidden="true">{{ $item->color }}</span></span></label>
                @endforeach
            </div>
        </fieldset>
    @endif

    <fieldset>
        <legend class="{{ $legend }}">{{ __('public.catalog.gender_label') }}</legend>
        <div class="flex flex-wrap gap-2">
            <label><input type="radio" name="gender" value="" @checked($filters['gender'] === null) class="peer sr-only"><span class="{{ $chip }}">{{ __('public.catalog.all') }}</span></label>
            @foreach ($genders as $item)
                <label><input type="radio" name="gender" value="{{ $item->value }}" @checked($filters['gender'] === $item) class="peer sr-only"><span class="{{ $chip }}">{{ $item->label() }}</span></label>
            @endforeach
        </div>
    </fieldset>

    @if ($brands->isNotEmpty())
        <div>
            <label for="brand" class="{{ $legend }} block">{{ __('public.catalog.brand_label') }}</label>
            <x-select id="brand" name="brand">
                <option value="">{{ __('public.catalog.all') }}</option>
                @foreach ($brands as $item)<option value="{{ $item->slug }}" @selected($filters['brand'] === $item->slug)>{{ $item->name }}</option>@endforeach
            </x-select>
        </div>
    @endif

    <fieldset>
        <legend class="{{ $legend }}">{{ __('public.catalog.price_label') }}</legend>
        <div class="grid grid-cols-2 gap-2">
            <div><label for="min_price" class="sr-only">{{ __('public.catalog.min_price_label') }}</label><input id="min_price" name="min_price" type="number" inputmode="numeric" min="0" step="1000" value="{{ $filters['min_price'] }}" placeholder="{{ __('public.catalog.min_price_label') }}" class="form-control tabular-nums"></div>
            <div><label for="max_price" class="sr-only">{{ __('public.catalog.max_price_label') }}</label><input id="max_price" name="max_price" type="number" inputmode="numeric" min="0" step="1000" value="{{ $filters['max_price'] }}" placeholder="{{ __('public.catalog.max_price_label') }}" class="form-control tabular-nums"></div>
        </div>
    </fieldset>

    <div class="sticky bottom-0 -mx-4 flex gap-2 border-t border-border bg-background px-4 py-4 lg:static lg:mx-0 lg:border-0 lg:p-0">
        <x-button type="submit" class="flex-1">{{ __('public.catalog.filter') }}</x-button>
        @if ($activeFilters > 0)
            <x-button :href="route('catalog.index')" variant="outline">{{ __('public.catalog.clear_all') }}</x-button>
        @endif
    </div>
</form>
