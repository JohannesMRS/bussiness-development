@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-md border border-success/40 bg-success/10 px-4 py-3 text-sm font-medium text-foreground']) }}>
        {{ $status }}
    </div>
@endif
