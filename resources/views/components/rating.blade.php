@props(['average' => null, 'count' => 0])
@if ((int) $count > 0 && $average !== null)
    @php($formatted = number_format((float) $average, 1, ',', '.'))
    <span {{ $attributes->class(['inline-flex items-center gap-1 text-sm text-foreground']) }} aria-label="{{ __('public.product.rating_label', ['avg' => $formatted, 'count' => (int) $count]) }}" role="img">
        <x-icon name="star" class="h-4 w-4 fill-current text-foreground" />
        <span aria-hidden="true" class="font-semibold tabular-nums">{{ $formatted }}</span>
        <span aria-hidden="true" class="text-muted-foreground tabular-nums">({{ (int) $count }})</span>
    </span>
@endif
