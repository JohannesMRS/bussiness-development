@props(['active' => false])
@php
    $classes = 'inline-flex min-h-11 items-center border-b-2 px-1 text-sm font-semibold transition-colors duration-150 '.($active
        ? 'border-foreground text-foreground'
        : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground');
@endphp
<a @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
