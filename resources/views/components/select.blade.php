@props(['disabled' => false, 'invalid' => false])
<select @disabled($disabled) @if ($invalid) aria-invalid="true" @endif {{ $attributes->class(['form-control pe-10 disabled:cursor-not-allowed disabled:opacity-50', 'border-destructive' => $invalid]) }}>{{ $slot }}</select>
