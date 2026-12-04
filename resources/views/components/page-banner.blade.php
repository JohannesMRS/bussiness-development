@props(['variant' => 'lime', 'title', 'echo' => null, 'id' => 'page-title'])
{{-- Page opener for the shop pages (docs/design-system/design.md "Page identities"). Same parts, different composition per variant:
     lime = Lime stage with an outline echo; asphalt = Asphalt frame with a Lime title and a flat Lime side bar.
     The h1 holds the readable title; echo and side bar are decorative and aria-hidden. No motion on shop pages. --}}
@php($lime = $variant === 'lime')
<section data-page-banner="{{ $variant }}" aria-labelledby="{{ $id }}" @class(['relative isolate overflow-hidden', 'bg-lime text-asphalt' => $lime, 'frame bg-background text-foreground' => ! $lime])>
    <div class="page-container relative z-10 py-10 sm:py-14 {{ $lime ? '' : 'pe-[16%] sm:pe-[14%]' }}">
        <h1 id="{{ $id }}" @class(['font-display text-[clamp(3.25rem,10vw,8rem)]', 'text-primary' => ! $lime])>{{ $title }}</h1>
        @if (trim((string) $slot) !== '')
            <div class="mt-4 max-w-2xl text-base leading-7 {{ $lime ? 'font-medium' : 'text-muted-foreground' }}">{{ $slot }}</div>
        @endif
    </div>
    @if ($lime && $echo)
        <span aria-hidden="true" class="font-display text-outline absolute -bottom-[0.12em] -end-[2vw] z-0 hidden select-none whitespace-nowrap text-[clamp(5rem,16vw,15rem)] sm:block">{{ $echo }}</span>
    @elseif (! $lime)
        <div aria-hidden="true" class="absolute inset-y-0 end-0 z-0 w-[12%] bg-primary sm:w-[10%]"></div>
    @endif
</section>
