@props(['active' => false])
@php
    $classes = 'flex min-h-11 w-full items-center rounded-md px-3 text-start text-base font-semibold transition-colors duration-150 '.($active
        ? 'bg-accent text-accent-foreground'
        : 'text-foreground hover:bg-accent');
@endphp
<a @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
