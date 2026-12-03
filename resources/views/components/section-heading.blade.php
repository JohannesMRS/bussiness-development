@props(['title', 'eyebrow' => null, 'href' => null, 'linkLabel' => null, 'id' => null])
<div {{ $attributes->class(['flex flex-wrap items-end justify-between gap-4']) }}>
    <div>
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h2 @if ($id) id="{{ $id }}" @endif class="mt-1 text-2xl font-bold tracking-tight text-foreground sm:text-3xl">{{ $title }}</h2>
    </div>
    @if ($href && $linkLabel)
        <a href="{{ $href }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-foreground underline-offset-4 hover:underline">{{ $linkLabel }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
    @endif
</div>
