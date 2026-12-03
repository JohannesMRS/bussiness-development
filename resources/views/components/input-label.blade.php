@props(['value' => null, 'required' => false])
<label {{ $attributes->merge(['class' => 'mb-1.5 block text-sm font-semibold text-foreground']) }}>
    {{ $value ?? $slot }}@if ($required)<span class="text-destructive" aria-hidden="true"> *</span>@endif
</label>
