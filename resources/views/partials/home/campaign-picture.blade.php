{{-- The campaign cut-out (public/images/campaign, built by `php artisan media:campaign`). Expects $position, $alt, $sizes; optional $fit (default object-cover) and $priority. --}}
<picture>
    <source type="image/webp" srcset="{{ asset('images/campaign/casualmodel-800.webp') }} 800w, {{ asset('images/campaign/casualmodel-1200.webp') }} 1200w, {{ asset('images/campaign/casualmodel-1600.webp') }} 1600w" sizes="{{ $sizes }}">
    <img src="{{ asset('images/campaign/casualmodel-1200.png') }}" width="1200" height="800" alt="{{ $alt }}"
        @if ($priority ?? false) fetchpriority="high" @else loading="lazy" decoding="async" @endif
        class="h-full w-full {{ $fit ?? 'object-cover' }}" style="object-position: {{ $position }}">
</picture>
