@props(['messages'])
@if ($messages)
    <ul role="alert" {{ $attributes->merge(['class' => 'mt-1.5 space-y-1 text-sm font-medium text-destructive']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
