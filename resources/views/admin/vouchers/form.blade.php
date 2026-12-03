<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Voucher</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">{{ $voucher ? 'Ubah '.$voucher->code : 'Buat voucher' }}</h1></div>
    </x-slot>
    <main class="page-container max-w-2xl py-8 text-sm">
        <form method="POST" action="{{ $voucher ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}" class="dashboard-card grid gap-4 sm:grid-cols-2">
            @csrf
            @if ($voucher) @method('PUT') @endif
            <div><x-input-label for="code" value="Kode" /><x-text-input id="code" name="code" :value="old('code', $voucher?->code)" required maxlength="40" class="uppercase" /><x-input-error :messages="$errors->get('code')" /></div>
            <div><x-input-label for="description" value="Keterangan (opsional)" /><x-text-input id="description" name="description" :value="old('description', $voucher?->description)" maxlength="255" /></div>
            <div>
                <x-input-label for="type" value="Jenis" />
                <select id="type" name="type" class="form-control">@foreach (\App\Enums\VoucherType::cases() as $type)<option value="{{ $type->value }}" @selected(old('type', $voucher?->type->value) === $type->value)>{{ $type->label() }}</option>@endforeach</select>
            </div>
            <div><x-input-label for="value" value="Nilai (% atau Rp)" /><x-text-input id="value" name="value" type="number" min="1" :value="old('value', $voucher?->value)" required /><x-input-error :messages="$errors->get('value')" /></div>
            <div><x-input-label for="max_discount" value="Maks. diskon Rp (untuk persen, opsional)" /><x-text-input id="max_discount" name="max_discount" type="number" min="1" :value="old('max_discount', $voucher?->max_discount)" /><x-input-error :messages="$errors->get('max_discount')" /></div>
            <div><x-input-label for="min_spend" value="Min. belanja Rp (tanpa ongkir)" /><x-text-input id="min_spend" name="min_spend" type="number" min="0" :value="old('min_spend', $voucher?->min_spend ?? 0)" /><x-input-error :messages="$errors->get('min_spend')" /></div>
            <div><x-input-label for="quota" value="Kuota total (kosong = tanpa batas)" /><x-text-input id="quota" name="quota" type="number" min="1" :value="old('quota', $voucher?->quota)" /><x-input-error :messages="$errors->get('quota')" /></div>
            <div><x-input-label for="per_customer_limit" value="Batas per customer" /><x-text-input id="per_customer_limit" name="per_customer_limit" type="number" min="1" :value="old('per_customer_limit', $voucher?->per_customer_limit ?? 1)" required /><x-input-error :messages="$errors->get('per_customer_limit')" /></div>
            <div><x-input-label for="starts_at" value="Mulai (opsional)" /><x-text-input id="starts_at" name="starts_at" type="datetime-local" :value="old('starts_at', $voucher?->starts_at?->format('Y-m-d\TH:i'))" /></div>
            <div><x-input-label for="ends_at" value="Berakhir (opsional)" /><x-text-input id="ends_at" name="ends_at" type="datetime-local" :value="old('ends_at', $voucher?->ends_at?->format('Y-m-d\TH:i'))" /><x-input-error :messages="$errors->get('ends_at')" /></div>
            <label class="flex items-center gap-2 sm:col-span-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher?->is_active ?? true))> Aktif</label>
            <div class="flex gap-3 sm:col-span-2"><x-primary-button>Simpan</x-primary-button><a href="{{ route('admin.vouchers.index') }}" class="underline">Batal</a></div>
        </form>
    </main>
</x-app-layout>
