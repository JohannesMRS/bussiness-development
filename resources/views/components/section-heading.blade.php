@props(['title', 'eyebrow' => null, 'href' => null, 'linkLabel' => null, 'id' => null])
{{-- Section opener shared by every page below the hero: heavy rule, display title, Lime "view all" block (docs/design-system/design.md "Page identities"). --}}
<div data-section-heading {{ $attributes->class(['flex flex-wrap items-end justify-between gap-4 border-t-[6px] border-foreground pt-4']) }}>
    <div>
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h2 @if ($id) id="{{ $id }}" @endif class="font-display text-[clamp(2.25rem,5vw,4rem)]">{{ $title }}</h2>
    </div>
    @if ($href && $linkLabel)
        <a href="{{ $href }}" class="inline-flex min-h-11 items-center gap-1.5 bg-lime px-4 text-sm font-semibold text-asphalt underline-offset-4 hover:underline">{{ $linkLabel }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
    @endif
</div>
