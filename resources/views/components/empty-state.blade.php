@props(['title', 'description' => null, 'action' => null, 'href' => null])
<section {{ $attributes->class(['rounded-lg border border-dashed border-input bg-card px-6 py-12 text-center']) }}>
    <h3 class="text-xl font-bold text-foreground">{{ $title }}</h3>
    @if ($description)<p class="mx-auto mt-2 max-w-md text-sm leading-6 text-muted-foreground">{{ $description }}</p>@endif
    @if (isset($actions) && $actions->isNotEmpty())
        <div class="mt-6 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @elseif ($action && $href)
        <div class="mt-6"><x-button :href="$href">{{ $action }}</x-button></div>
    @endif
</section>
