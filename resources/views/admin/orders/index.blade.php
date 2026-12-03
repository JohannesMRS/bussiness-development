<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Pesanan</h1></div>
    </x-slot>
    <div class="page-container space-y-6 py-8">
        @if (session('status'))<p class="text-sm font-semibold text-foreground">{{ session('status') }}</p>@endif
        @if ($refundsNeeded->isNotEmpty())
            <section class="dashboard-card text-sm">
                <h2 class="font-bold text-destructive">Perlu refund manual</h2>
                <p class="text-muted-foreground">Dana masuk setelah checkout ditutup (stok sudah dikembalikan). Kembalikan dana lewat dashboard Midtrans.</p>
                <ul class="mt-2">
                    @foreach ($refundsNeeded as $checkout)
                        <li class="mt-2">{{ $checkout->code }} · Rp {{ number_format($checkout->grand_total, 0, ',', '.') }} · {{ $checkout->payment_status->label() }} · masuk {{ $checkout->refund_required_at->format('d M Y H:i') }}
                            <form method="POST" action="{{ route('admin.refunds.complete', $checkout->code) }}" class="mt-1 flex gap-2">@csrf<x-text-input name="refund_note" required maxlength="500" placeholder="Catatan refund, mis. tanggal & ref. Midtrans" /><x-primary-button>Sudah direfund</x-primary-button></form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex items-end gap-2 text-sm">
            <select name="status" class="form-control max-w-xs" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach (\App\Enums\OrderStatus::cases() as $option)<option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>@endforeach
            </select>
            <noscript><button class="underline">Filter</button></noscript>
        </form>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead><tr class="text-muted-foreground"><th class="px-4 py-2">Kode</th><th>Seller</th><th>Customer</th><th>Subtotal</th><th>Komisi</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-t border-border">
                            <td class="px-4 py-2"><a class="underline" href="{{ route('admin.orders.show', $order->code) }}">{{ $order->code }}</a></td>
                            <td>{{ $order->seller->bussiness_name ?? $order->seller->name }}</td>
                            <td>{{ $order->checkout->customer?->name ?? '-' }}</td>
                            <td>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($order->commission_amount, 0, ',', '.') }}</td>
                            <td>{{ $order->status->label() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-muted-foreground">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $orders->links() }}
    </div>
</x-app-layout>
