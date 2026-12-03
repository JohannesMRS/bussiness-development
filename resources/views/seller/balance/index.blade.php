<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Ruang kerja seller</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Saldo & pencairan</h1></div>
    </x-slot>
    <main class="page-container max-w-5xl space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-ink">{{ session('status') }}</p>@endif
        <section class="grid gap-4 sm:grid-cols-2">
            <article class="dashboard-card"><p class="text-muted">Saldo</p><p class="mt-1 font-display text-3xl font-bold text-ink">Rp {{ number_format($balance, 0, ',', '.') }}</p><p class="mt-1 text-xs text-muted">Dari pesanan yang sudah selesai, dikurangi komisi platform.</p></article>
            <article class="dashboard-card"><p class="text-muted">Bisa dicairkan</p><p class="mt-1 font-display text-3xl font-bold text-ink">Rp {{ number_format($available, 0, ',', '.') }}</p><p class="mt-1 text-xs text-muted">Saldo dikurangi pengajuan yang belum diproses.</p></article>
        </section>

        <section class="dashboard-card space-y-3">
            <h2 class="font-bold text-ink">Ajukan pencairan</h2>
            <form method="POST" action="{{ route('seller.balance.payout') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <div><x-input-label for="amount" value="Jumlah (min. Rp {{ number_format($minimum, 0, ',', '.') }})" /><x-text-input id="amount" name="amount" type="number" min="{{ $minimum }}" max="{{ max($available, $minimum) }}" :value="old('amount', $available >= $minimum ? $available : null)" required /><x-input-error :messages="$errors->get('amount')" /></div>
                <div><x-input-label for="bank_name" value="Bank / e-wallet" /><x-text-input id="bank_name" name="bank_name" :value="old('bank_name', $lastPayout?->bank_name)" required maxlength="100" placeholder="BCA, BRI, Mandiri, DANA, ..." /><x-input-error :messages="$errors->get('bank_name')" /></div>
                <div><x-input-label for="account_name" value="Nama pemilik rekening" /><x-text-input id="account_name" name="account_name" :value="old('account_name', $lastPayout?->account_name)" required maxlength="150" /><x-input-error :messages="$errors->get('account_name')" /></div>
                <div><x-input-label for="account_number" value="Nomor rekening" /><x-text-input id="account_number" name="account_number" :value="old('account_number', $lastPayout?->account_number)" required maxlength="50" inputmode="numeric" /><x-input-error :messages="$errors->get('account_number')" /></div>
                <div class="sm:col-span-2"><x-primary-button :disabled="$available < $minimum">Ajukan pencairan</x-primary-button></div>
            </form>
        </section>

        <section class="dashboard-card space-y-2">
            <h2 class="font-bold text-ink">Riwayat pencairan</h2>
            @forelse ($payouts as $payout)
                <p>#{{ $payout->id }} · Rp {{ number_format($payout->amount, 0, ',', '.') }} · {{ $payout->bank_name }} {{ $payout->account_number }} · <strong>{{ $payout->status->label() }}</strong> · {{ $payout->created_at->format('d M Y') }}
                    @if ($payout->proof_path) · <a class="underline" href="{{ route('seller.balance.proof', $payout->id) }}">bukti transfer</a>@endif
                    @if ($payout->note)<br><span class="text-muted">Catatan admin: {{ $payout->note }}</span>@endif</p>
            @empty
                <p class="text-muted">Belum ada pengajuan.</p>
            @endforelse
        </section>

        <section class="dashboard-card overflow-x-auto">
            <h2 class="font-bold text-ink">Mutasi saldo</h2>
            <table class="mt-2 w-full text-left">
                <thead><tr class="text-muted"><th>Tanggal</th><th>Keterangan</th><th>Masuk</th><th>Keluar</th><th>Saldo</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr class="border-t border-slate-200 dark:border-slate-700"><td class="py-1">{{ $entry->created_at->format('d M Y H:i') }}</td><td>{{ $entry->description }}</td><td>@if ($entry->type === \App\Enums\LedgerEntryType::Credit)Rp {{ number_format($entry->amount, 0, ',', '.') }}@endif</td><td>@if ($entry->type === \App\Enums\LedgerEntryType::Debit)Rp {{ number_format($entry->amount, 0, ',', '.') }}@endif</td><td>Rp {{ number_format($entry->balance_after, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="py-2 text-muted">Saldo bertambah saat pesanan berstatus selesai.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $entries->links() }}
        </section>
    </main>
</x-app-layout>
