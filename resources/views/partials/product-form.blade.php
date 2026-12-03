{{--
    Shared product fields for seller and admin create/edit forms.
    Expects: $categories, $brands, $genders, and optionally $product (edit).
--}}
@php
    $product ??= null;
    $variantRows = old('variants', $product?->activeVariants->map(fn ($variant) => [
        'id' => $variant->id,
        'size' => $variant->size,
        'color' => $variant->color,
        'color_hex' => $variant->color_hex,
        'stock' => $variant->stock,
        'price_override' => $variant->price_override,
    ])->values()->all() ?? []);
    $variantRows = $variantRows === [] ? [['size' => '', 'color' => '', 'color_hex' => '', 'stock' => 0, 'price_override' => '']] : array_values($variantRows);
@endphp

<div class="grid gap-5 sm:grid-cols-3">
    <div>
        <label for="category_id" class="mb-2 block text-sm font-semibold text-foreground">Kategori</label>
        <select id="category_id" name="category_id" required class="form-control">
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')<x-input-error :messages="[$message]" />@enderror
    </div>
    <div>
        <label for="brand_id" class="mb-2 block text-sm font-semibold text-foreground">Brand <span class="font-normal text-muted-foreground">(opsional)</span></label>
        <select id="brand_id" name="brand_id" class="form-control">
            <option value="">Tanpa brand</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}" @selected(old('brand_id', $product?->brand_id) == $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
        @error('brand_id')<x-input-error :messages="[$message]" />@enderror
    </div>
    <div>
        <label for="gender" class="mb-2 block text-sm font-semibold text-foreground">Gender</label>
        <select id="gender" name="gender" required class="form-control">
            @foreach ($genders as $gender)
                <option value="{{ $gender->value }}" @selected(old('gender', $product?->gender?->value ?? 'unisex') === $gender->value)>{{ $gender->label() }}</option>
            @endforeach
        </select>
        @error('gender')<x-input-error :messages="[$message]" />@enderror
    </div>
</div>

<div>
    <label for="title" class="mb-2 block text-sm font-semibold text-foreground">Nama produk</label>
    <input id="title" name="title" value="{{ old('title', $product?->title) }}" required class="form-control">
    @error('title')<x-input-error :messages="[$message]" />@enderror
</div>
<div>
    <label for="short_description" class="mb-2 block text-sm font-semibold text-foreground">Deskripsi singkat</label>
    <textarea id="short_description" name="short_description" rows="3" required class="form-control">{{ old('short_description', $product?->short_description) }}</textarea>
    @error('short_description')<x-input-error :messages="[$message]" />@enderror
</div>
<div>
    <label for="full_description" class="mb-2 block text-sm font-semibold text-foreground">Deskripsi lengkap</label>
    <textarea id="full_description" name="full_description" rows="6" required class="form-control">{{ old('full_description', $product?->full_description) }}</textarea>
    @error('full_description')<x-input-error :messages="[$message]" />@enderror
</div>

<div class="grid gap-5 sm:grid-cols-4">
    <div>
        <label for="price" class="mb-2 block text-sm font-semibold text-foreground">Harga (Rp)</label>
        <input id="price" name="price" type="number" min="1" step="1" value="{{ old('price', $product?->price) }}" required class="form-control">
        @error('price')<x-input-error :messages="[$message]" />@enderror
    </div>
    <div>
        <label for="compare_at_price" class="mb-2 block text-sm font-semibold text-foreground">Harga coret <span class="font-normal text-muted-foreground">(opsional)</span></label>
        <input id="compare_at_price" name="compare_at_price" type="number" min="1" step="1" value="{{ old('compare_at_price', $product?->compare_at_price) }}" class="form-control">
        @error('compare_at_price')<x-input-error :messages="[$message]" />@enderror
    </div>
    <div>
        <label for="weight_grams" class="mb-2 block text-sm font-semibold text-foreground">Berat (gram)</label>
        <input id="weight_grams" name="weight_grams" type="number" min="1" step="1" value="{{ old('weight_grams', $product?->weight_grams ?? 1000) }}" required class="form-control">
        @error('weight_grams')<x-input-error :messages="[$message]" />@enderror
    </div>
    <div>
        <label for="material" class="mb-2 block text-sm font-semibold text-foreground">Bahan <span class="font-normal text-muted-foreground">(opsional)</span></label>
        <input id="material" name="material" value="{{ old('material', $product?->material) }}" class="form-control">
        @error('material')<x-input-error :messages="[$message]" />@enderror
    </div>
</div>

<fieldset>
    <legend class="mb-2 text-sm font-semibold text-foreground">Foto produk <span class="font-normal text-muted-foreground">(1–{{ \App\Models\Product::MAX_IMAGES }} foto, JPG/PNG/WebP, maks 2 MB per foto; foto pertama jadi sampul)</span></legend>
    @if ($product?->images->isNotEmpty())
        <div class="mb-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
            @foreach ($product->images as $image)
                <label class="block text-xs text-muted-foreground">
                    <img src="{{ $image->url }}" alt="Foto {{ $loop->iteration }}" width="120" height="120" class="aspect-square w-full rounded-md object-cover">
                    <span class="mt-1 flex items-center gap-1"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, old('remove_images', []))) > Hapus</span>
                </label>
            @endforeach
        </div>
    @endif
    <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" @required($product === null) class="form-control">
    @error('images')<x-input-error :messages="[$message]" />@enderror
    @error('images.*')<x-input-error :messages="[$message]" />@enderror
    @error('remove_images.*')<x-input-error :messages="[$message]" />@enderror
</fieldset>

<fieldset x-data="{ rows: @js($variantRows), blank() { return { size: '', color: '', color_hex: '', stock: 0, price_override: '' } } }">
    <legend class="mb-2 text-sm font-semibold text-foreground">Varian (ukuran, warna, stok)</legend>
    <p class="mb-3 text-xs text-muted-foreground">Harga khusus diisi hanya jika varian ini berbeda dari harga produk. SKU dibuat otomatis.</p>
    @error('variants')<x-input-error :messages="[$message]" />@enderror
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="text-xs text-muted-foreground"><th class="p-1">Ukuran</th><th class="p-1">Warna</th><th class="p-1">Kode warna</th><th class="p-1">Stok</th><th class="p-1">Harga khusus</th><th class="p-1"></th></tr></thead>
            <tbody>
                <template x-for="(row, index) in rows" :key="index">
                    <tr>
                        <td class="p-1">
                            <template x-if="row.id"><input type="hidden" :name="`variants[${index}][id]`" :value="row.id"></template>
                            <input :name="`variants[${index}][size]`" x-model="row.size" required maxlength="20" class="form-control" placeholder="42 / M">
                        </td>
                        <td class="p-1"><input :name="`variants[${index}][color]`" x-model="row.color" required maxlength="40" class="form-control" placeholder="Hitam"></td>
                        <td class="p-1"><input :name="`variants[${index}][color_hex]`" x-model="row.color_hex" maxlength="7" class="form-control" placeholder="#111111"></td>
                        <td class="p-1"><input type="number" min="0" :name="`variants[${index}][stock]`" x-model="row.stock" required class="form-control"></td>
                        <td class="p-1"><input type="number" min="1" :name="`variants[${index}][price_override]`" x-model="row.price_override" class="form-control"></td>
                        <td class="p-1"><button type="button" @click="rows.splice(index, 1)" x-show="rows.length > 1" class="text-sm font-semibold text-destructive">Hapus</button></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <button type="button" @click="rows.push(blank())" class="mt-2 text-sm font-semibold underline">+ Tambah varian</button>
    @foreach ($errors->get('variants.*') as $messages)
        <x-input-error :messages="$messages" />
    @endforeach
</fieldset>

<div>
    <label for="size_chart" class="mb-2 block text-sm font-semibold text-foreground">Size chart produk <span class="font-normal text-muted-foreground">(opsional; kosongkan untuk memakai size chart kategori)</span></label>
    <textarea id="size_chart" name="size_chart" rows="5" class="form-control font-mono text-sm" placeholder="EU, Panjang kaki (cm)&#10;40, 25&#10;41, 25.7">{{ old('size_chart', $product?->sizeChart?->toText()) }}</textarea>
    <p class="mt-1 text-xs text-muted-foreground">Satu baris per ukuran, kolom dipisah koma. Baris pertama adalah judul kolom.</p>
    @error('size_chart')<x-input-error :messages="[$message]" />@enderror
</div>
