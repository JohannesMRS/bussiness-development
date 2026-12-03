<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Pencairan dana</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">#{{ $payout->id }} · {{ $payout->status->label() }}</h1></div>
    </x-slot>
    <main class="page-container max-w-3xl space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-ink">{{ session('status') }}</p>@endif
        @foreach ($errors->all() as $error)<p class="text-rose-700 dark:text-rose-300">{{ $error }}</p>@endforeach
        <section class="dashboard-card space-y-1">
            <p>Seller: <strong>{{ $payout->seller->bussiness_name ?? $payout->seller->name }}</strong> ({{ $payout->seller->email }})</p>
            <p>Jumlah: <strong>Rp {{ number_format($payout->amount, 0, ',', '.') }}</strong></p>
            <p>Transfer ke: <strong>{{ $payout->bank_name }} {{ $payout->account_number }}</strong> a.n. {{ $payout->account_name }}</p>
            <p>Saldo seller saat ini: Rp {{ number_format($balance, 0, ',', '.') }}</p>
            @if ($payout->processed_at)<p>Diproses {{ $payout->processed_at->format('d M Y H:i') }} oleh {{ $payout->processedBy?->name }}@if ($payout->note): {{ $payout->note }}@endif</p>@endif
            @if ($payout->proof_path)<p><a class="underline" href="{{ route('admin.payouts.proof', $payout) }}">Unduh bukti transfer</a></p>@endif
        </section>

        @if ($payout->status === \App\Enums\PayoutStatus::Requested)
            <form method="POST" action="{{ route('admin.payouts.pay', $payout) }}" enctype="multipart/form-data" class="dashboard-card space-y-2">
                @csrf
                <h2 class="font-bold text-ink">Sudah ditransfer</h2>
                <x-input-label for="proof" value="Bukti transfer (JPG/PNG/WebP/PDF, maks 4 MB)" />
                <input id="proof" name="proof" type="file" required accept="image/jpeg,image/png,image/webp,application/pdf" class="form-control">
                <x-input-label for="pay_note" value="Catatan (opsional)" />
                <x-text-input id="pay_note" name="note" maxlength="500" />
                <x-primary-button>Tandai sudah ditransfer</x-primary-button>
            </form>
            <form method="POST" action="{{ route('admin.payouts.reject', $payout) }}" class="dashboard-card space-y-2">
                @csrf
                <h2 class="font-bold text-ink">Tolak</h2>
                <x-input-label for="reject_note" value="Alasan (terlihat oleh seller)" />
                <x-text-input id="reject_note" name="note" required maxlength="500" />
                <x-danger-button>Tolak pencairan</x-danger-button>
            </form>
        @endif

        <section class="dashboard-card">
            <h2 class="font-bold text-ink">Mutasi terakhir seller</h2>
            @foreach ($entries as $entry)<p>{{ $entry->created_at->format('d M Y') }} · {{ $entry->description }} · {{ $entry->type === \App\Enums\LedgerEntryType::Credit ? '+' : '−' }}Rp {{ number_format($entry->amount, 0, ',', '.') }} · saldo Rp {{ number_format($entry->balance_after, 0, ',', '.') }}</p>@endforeach
        </section>
        <a href="{{ route('admin.payouts.index') }}" class="underline">← Semua pencairan</a>
    </main>
</x-app-layout>
