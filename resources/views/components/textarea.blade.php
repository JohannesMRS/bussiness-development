@props(['disabled' => false, 'invalid' => false])
<textarea @disabled($disabled) @if ($invalid) aria-invalid="true" @endif {{ $attributes->class(['form-control leading-relaxed disabled:cursor-not-allowed disabled:opacity-50', 'border-destructive' => $invalid]) }}>{{ $slot }}</textarea>
