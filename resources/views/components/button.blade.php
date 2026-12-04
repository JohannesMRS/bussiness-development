@props(['href' => null, 'variant' => 'default', 'size' => 'default', 'type' => 'button'])
{{-- size="icon" needs an aria-label: the slot is only an icon. Legacy variant names are accepted as aliases. --}}
@php
    $variant = match ($variant) {
        'primary', 'accent' => 'default',
        'quiet' => 'ghost',
        'danger' => 'destructive',
        default => $variant,
    };
    $variantClasses = match ($variant) {
        'secondary' => 'bg-secondary text-secondary-foreground hover:bg-accent',
        'outline' => 'border border-input bg-transparent text-foreground hover:bg-accent hover:text-accent-foreground',
        'ghost' => 'bg-transparent text-foreground hover:bg-accent hover:text-accent-foreground',
        'destructive' => 'bg-destructive text-destructive-foreground hover:bg-destructive/90',
        'inverse' => 'bg-warm-white text-asphalt hover:bg-warm-white/90',
        'stage' => 'bg-asphalt text-lime hover:bg-graphite',
        default => 'bg-primary text-primary-foreground hover:bg-primary/90',
    };
    $sizeClasses = match ($size) {
        'sm' => 'min-h-9 px-3 text-sm',
        'lg' => 'min-h-12 px-7 text-base',
        'icon' => 'h-11 w-11 shrink-0',
        default => 'min-h-11 px-5 text-sm',
    };
    $classes = ['inline-flex items-center justify-center gap-2 rounded-md font-semibold transition-colors duration-150 disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50', $variantClasses, $sizeClasses];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
