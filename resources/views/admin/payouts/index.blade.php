<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Pencairan dana seller</h1></div>
    </x-slot>
    <div class="page-container space-y-6 py-8 text-sm">
        <nav class="flex gap-4">
            @foreach (\App\Enums\PayoutStatus::cases() as $option)
                <a href="{{ route('admin.payouts.index', ['status' => $option->value]) }}" @class(['font-bold text-foreground underline' => $status === $option, 'text-muted-foreground' => $status !== $option])>{{ $option->label() }}</a>
            @endforeach
        </nav>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted-foreground"><th class="px-4 py-2">#</th><th>Seller</th><th>Jumlah</th><th>Rekening</th><th>Diajukan</th></tr></thead>
                <tbody>
                    @forelse ($payouts as $payout)
                        <tr class="border-t border-border">
                            <td class="px-4 py-2"><a class="underline" href="{{ route('admin.payouts.show', $payout) }}">#{{ $payout->id }}</a></td>
                            <td>{{ $payout->seller->bussiness_name ?? $payout->seller->name }}</td>
                            <td>Rp {{ number_format($payout->amount, 0, ',', '.') }}</td>
                            <td>{{ $payout->bank_name }} · {{ $payout->account_number }} · {{ $payout->account_name }}</td>
                            <td>{{ $payout->created_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-muted-foreground">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $payouts->links() }}
    </div>
</x-app-layout>
