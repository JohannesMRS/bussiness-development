<x-app-layout>
    <x-slot name="header">
        <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-primary dark:text-blue-200">Ruang kerja seller</p><h1 class="mt-1 font-display text-2xl font-bold text-ink">Pesanan masuk</h1></div>
    </x-slot>
    <main class="page-container space-y-6 py-8">
        <form method="GET" action="{{ route('seller.orders.index') }}" class="flex items-end gap-2 text-sm">
            <select name="status" class="form-control max-w-xs" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach ($statuses as $option)<option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>@endforeach
            </select>
            <noscript><button class="underline">Filter</button></noscript>
        </form>
        <section class="dashboard-card divide-y divide-slate-100 p-0 text-sm dark:divide-slate-800">
            @forelse ($orders as $order)
                <a href="{{ route('seller.orders.show', $order->code) }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-primary/5">
                    <span><strong>{{ $order->code }}</strong><br><span class="text-muted">{{ $order->items->sum('quantity') }} pcs · Rp {{ number_format($order->subtotal, 0, ',', '.') }} · {{ $order->created_at->format('d M Y H:i') }}</span></span>
                    <x-badge>{{ $order->status->label() }}</x-badge>
                </a>
            @empty
                <div class="p-6"><x-empty-state title="Belum ada pesanan" description="Pesanan yang sudah dibayar customer akan muncul di sini." /></div>
            @endforelse
        </section>
        {{ $orders->links() }}
    </main>
</x-app-layout>
