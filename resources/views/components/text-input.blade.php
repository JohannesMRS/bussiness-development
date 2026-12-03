@props(['disabled' => false, 'invalid' => false, 'errorId' => null])
<input @disabled($disabled) @if ($invalid) aria-invalid="true" @if ($errorId) aria-describedby="{{ $errorId }}" @endif @endif {{ $attributes->class(['form-control disabled:cursor-not-allowed disabled:opacity-50', 'border-destructive' => $invalid]) }}>
