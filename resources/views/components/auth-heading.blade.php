@props(['title', 'lead' => null])
{{-- Heading shared by every auth screen: heavy rule, display title, short lead. --}}
<div data-auth-heading class="border-t-[6px] border-foreground pt-5">
    <h1 class="font-display text-[clamp(3rem,6vw,4.5rem)]">{{ $title }}</h1>
    @if ($lead)<p class="mt-3 text-sm leading-6 text-muted-foreground">{{ $lead }}</p>@endif
</div>
