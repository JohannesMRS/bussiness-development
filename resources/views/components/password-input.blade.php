@props(['invalid' => false, 'errorId' => null])
{{-- Password field with a show/hide toggle. The toggle is a real button with aria-pressed; without JS the field stays a password field. --}}
<div class="relative" x-data="{ visible: false }">
    <x-text-input type="password" x-bind:type="visible ? 'text' : 'password'" :invalid="$invalid" :error-id="$errorId" {{ $attributes->class(['pe-12']) }} />
    <button type="button" class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-md text-muted-foreground hover:text-foreground"
        x-on:click="visible = ! visible" aria-pressed="false" x-bind:aria-pressed="visible.toString()" aria-label="{{ __('shop.auth.show_password') }}" hidden x-bind:hidden="false">
        <x-icon name="eye" class="h-5 w-5" x-show="! visible" />
        <x-icon name="eye-off" class="h-5 w-5" x-show="visible" x-cloak />
    </button>
</div>
