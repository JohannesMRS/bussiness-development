{{-- Gallery and variant stock for the admin and seller product detail pages. Expects $product with images and variants loaded. --}}
<section class="dashboard-card space-y-4">
    <h2 class="font-display text-lg font-bold text-ink">Foto & varian</h2>
    <div class="grid grid-cols-3 gap-2">
        @foreach ($product->images as $image)
            <img src="{{ $image->url }}" alt="Foto {{ $loop->iteration }} {{ $product->title }}" width="120" height="120" loading="lazy" class="aspect-square w-full rounded-xl object-cover">
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="text-xs text-muted"><th class="py-1">SKU</th><th class="py-1">Ukuran</th><th class="py-1">Warna</th><th class="py-1">Stok</th><th class="py-1">Harga</th></tr></thead>
            <tbody>
                @foreach ($product->activeVariants as $variant)
                    <tr class="border-t border-slate-200 dark:border-slate-700">
                        <td class="py-1 font-mono text-xs">{{ $variant->sku }}</td>
                        <td class="py-1">{{ $variant->size }}</td>
                        <td class="py-1">{{ $variant->color }}</td>
                        <td class="py-1">{{ $variant->stock }}</td>
                        <td class="py-1">Rp {{ number_format($product->effectivePrice($variant), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
