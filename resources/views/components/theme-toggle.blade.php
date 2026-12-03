@props(['label' => __('public.theme.toggle')])
<button type="button" data-theme-toggle aria-label="{{ $label }}" aria-pressed="false" title="{{ $label }}" {{ $attributes->class(['inline-flex h-11 w-11 items-center justify-center rounded-md text-foreground transition-colors duration-150 hover:bg-accent']) }}>
    <x-icon name="moon" class="dark:hidden" />
    <x-icon name="sun" class="hidden dark:block" />
</button>
