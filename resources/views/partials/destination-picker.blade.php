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
            this.message = body.message ?? (this.results.length ? '' : 'Wilayah tidak ditemukan.');
        },
        choose(result) { this.id = result.id; this.label = result.label; this.results = []; this.query = ''; },
    }" class="space-y-2">
    <input type="hidden" name="{{ $idName }}" :value="id">
    <input type="hidden" name="{{ $labelName }}" :value="label">
    <p class="text-sm text-ink" x-show="label">Terpilih: <strong x-text="label"></strong></p>
    <input type="search" x-model="query" @input.debounce.400ms="search()" @keydown.enter.prevent="search()" placeholder="Ketik nama kecamatan atau kota, min. 3 huruf" class="form-control" autocomplete="off">
    <p class="text-xs text-muted" x-show="message" x-text="message"></p>
    <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700" x-show="results.length">
        <template x-for="result in results" :key="result.id">
            <li><button type="button" class="w-full px-3 py-2 text-left text-sm hover:bg-primary/5" @click="choose(result)" x-text="result.label"></button></li>
        </template>
    </ul>
</div>
