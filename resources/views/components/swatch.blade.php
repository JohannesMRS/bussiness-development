@props(['hex' => null, 'label', 'selected' => false, 'size' => 'md'])
@php($safeHex = is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : null)
<span {{ $attributes->class(['inline-flex shrink-0 rounded-full border border-border', $size === 'sm' ? 'h-3.5 w-3.5' : 'h-5 w-5', 'ring-2 ring-foreground ring-offset-2 ring-offset-background' => $selected, 'bg-muted' => $safeHex === null]) }} @if ($safeHex) style="background-color: {{ $safeHex }}" @endif title="{{ $label }}"><span class="sr-only">{{ $label }}</span></span>
