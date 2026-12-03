{{-- The campaign photo (public/images/campaign, built by `php artisan media:campaign`). Expects $position, $alt, $sizes, optional $priority. --}}
<picture>
    <source type="image/webp" srcset="{{ asset('images/campaign/hoodie-800.webp') }} 800w, {{ asset('images/campaign/hoodie-1200.webp') }} 1200w, {{ asset('images/campaign/hoodie-1600.webp') }} 1600w" sizes="{{ $sizes }}">
    <img src="{{ asset('images/campaign/hoodie-1200.jpg') }}" width="1200" height="1800" alt="{{ $alt }}"
        @if ($priority ?? false) fetchpriority="high" @else loading="lazy" decoding="async" @endif
        class="h-full w-full object-cover" style="object-position: {{ $position }}">
</picture>
