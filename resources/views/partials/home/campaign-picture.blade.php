{{-- A campaign cut-out (public/images/campaign, built by `php artisan media:campaign`).
     Expects $position, $alt, $sizes. Optional: $name (default casualmodel), $widths (default 800/1200/1600), $fallback (default 1200 px PNG), $ratio ([width, height] of the fallback), $fit, $priority. --}}
@php
    $name = $name ?? 'casualmodel';
    $widths = $widths ?? [800, 1200, 1600];
    $fallback = $fallback ?? 1200;
    $ratio = $ratio ?? [1200, 800];
    $srcset = collect($widths)->map(fn (int $w): string => asset("images/campaign/$name-$w.webp")." {$w}w")->implode(', ');
@endphp
<picture>
    <source type="image/webp" srcset="{{ $srcset }}" sizes="{{ $sizes }}">
    <img src="{{ asset("images/campaign/$name-$fallback.png") }}" width="{{ $ratio[0] }}" height="{{ $ratio[1] }}" alt="{{ $alt }}"
        @if ($priority ?? false) fetchpriority="high" @else loading="lazy" decoding="async" @endif
        class="h-full w-full {{ $fit ?? 'object-cover' }}" style="object-position: {{ $position }}">
</picture>
