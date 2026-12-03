{{-- Area search (kecamatan/kelurahan) backed by destinations.search. Expects $idName, $labelName, $idValue, $labelValue. --}}
<div x-data="{
        query: '',
        results: [],
        message: '',
        id: @js($idValue),
        label: @js($labelValue),
        async search() {
            this.message = '';
            if (this.query.trim().length < 3) { this.results = []; return; }
            const response = await fetch(@js(route('destinations.search')) + '?q=' + encodeURIComponent(this.query), { headers: { Accept: 'application/json' } });
            const body = await response.json();
            this.results = body.data ?? [];
            this.message = body.message ?? (this.results.length ? '' : @js(__('shop.destination.not_found')));
        },
        choose(result) { this.id = result.id; this.label = result.label; this.results = []; this.query = ''; },
    }" class="space-y-2">
    @php($searchId = 'destination-search-'.$idName)
    <input type="hidden" name="{{ $idName }}" :value="id">
    <input type="hidden" name="{{ $labelName }}" :value="label">
    <p class="text-sm text-foreground" x-show="label" aria-live="polite">{{ __('shop.destination.selected') }}: <strong x-text="label"></strong></p>
    <label for="{{ $searchId }}" class="sr-only">{{ __('shop.destination.label') }}</label>
    <input id="{{ $searchId }}" type="search" x-model="query" @input.debounce.400ms="search()" @keydown.enter.prevent="search()" placeholder="{{ __('shop.destination.label') }} — {{ __('shop.destination.placeholder') }}" class="form-control w-full" autocomplete="off">
    <p class="text-sm text-muted-foreground" x-show="message" x-text="message" aria-live="polite"></p>
    <ul class="divide-y divide-border overflow-hidden rounded-md border border-border bg-popover shadow-popover" x-show="results.length">
        <template x-for="result in results" :key="result.id">
            <li><button type="button" class="min-h-11 w-full px-3 py-2 text-start text-sm text-foreground hover:bg-muted focus-visible:bg-muted" @click="choose(result)" x-text="result.label"></button></li>
        </template>
    </ul>
</div>
