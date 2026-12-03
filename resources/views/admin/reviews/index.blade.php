<x-app-layout>
    <x-slot name="header">
        <div><p class="eyebrow">Panel admin</p><h1 class="mt-1 font-heading text-2xl font-bold text-foreground">Ulasan</h1></div>
    </x-slot>
    <div class="page-container space-y-6 py-8 text-sm">
        @if (session('status'))<p class="font-semibold text-foreground">{{ session('status') }}</p>@endif
        <p class="text-muted-foreground">Ulasan yang melanggar aturan disembunyikan dari halaman produk, tidak dihapus.
            @if ($hiddenOnly)<a class="underline" href="{{ route('admin.reviews.index') }}">Tampilkan semua</a>@else<a class="underline" href="{{ route('admin.reviews.index', ['filter' => 'hidden']) }}">Hanya yang disembunyikan</a>@endif
        </p>
        <section class="dashboard-card overflow-x-auto p-0">
            <table class="w-full text-left">
                <thead><tr class="text-muted-foreground"><th class="px-4 py-2">Produk</th><th>Customer</th><th>Rating</th><th>Ulasan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr class="border-t border-border align-top">
                            <td class="px-4 py-2">{{ $review->product?->title ?? $review->orderItem?->product_title }}</td>
                            <td>{{ $review->user?->name }}</td>
                            <td>{{ $review->rating }}/5</td>
                            <td class="max-w-md whitespace-pre-line">{{ $review->body ?: '–' }}</td>
                            <td>{{ $review->hidden_at ? 'Disembunyikan' : 'Tampil' }}</td>
                            <td class="px-4 py-2">
                                <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">@csrf @method('PATCH')<button class="underline">{{ $review->hidden_at ? 'Tampilkan' : 'Sembunyikan' }}</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-muted-foreground">Belum ada ulasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $reviews->links() }}
    </div>
</x-app-layout>
