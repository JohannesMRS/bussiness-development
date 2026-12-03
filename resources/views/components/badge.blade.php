@props(['variant' => 'neutral'])
{{-- Meaning is always carried by the text; colour only supports it. --}}
@php
    $variantClasses = match ($variant) {
        'new' => 'bg-primary text-primary-foreground',
        'sale' => 'bg-deep text-white dark:bg-primary dark:text-primary-foreground',
        'soldout' => 'border border-input bg-card text-muted-foreground',
        'success' => 'bg-success text-success-foreground',
        'danger', 'destructive' => 'bg-destructive text-destructive-foreground',
        'warning', 'primary' => 'bg-accent text-accent-foreground',
        default => 'bg-secondary text-secondary-foreground',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-semibold uppercase tracking-wide', $variantClasses]) }}>{{ $slot }}</span>
