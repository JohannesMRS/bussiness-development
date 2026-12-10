<?php

namespace App\Filament\Support;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeChart;
use App\Models\User;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/** The product form shared by the admin and seller panels (the saving itself goes through ProductService). */
class ProductForm
{
    /** @return list<Section> */
    public static function sections(bool $withSeller): array
    {
        return [
            Section::make('Produk')->columns(2)->schema([
                ...($withSeller ? [
                    Select::make('seller_id')->label('Toko')->required()->searchable()->visibleOn('create')->columnSpanFull()
                        ->options(fn () => User::sellers()->active()->orderBy('bussiness_name')->get()->mapWithKeys(fn (User $u) => [$u->id => ($u->bussiness_name ?: $u->name).' ('.$u->email.')'])->all()),
                ] : []),
                TextInput::make('title')->label('Nama produk')->required()->maxLength(255)->columnSpanFull(),
                Select::make('category_id')->label('Kategori')->required()->options(fn () => Category::orderBy('name')->pluck('name', 'id')->all()),
                Select::make('brand_id')->label('Brand')->options(fn () => Brand::orderBy('name')->pluck('name', 'id')->all()),
                Select::make('gender')->label('Untuk')->required()->options(collect(Gender::cases())->mapWithKeys(fn (Gender $g) => [$g->value => $g->label()])),
                TextInput::make('material')->label('Bahan')->maxLength(255),
                Textarea::make('short_description')->label('Deskripsi singkat')->required()->maxLength(1000)->rows(2)->columnSpanFull(),
                Textarea::make('full_description')->label('Deskripsi lengkap')->required()->maxLength(20000)->rows(6)->columnSpanFull(),
            ]),
            Section::make('Harga & berat')->columns(3)->schema([
                TextInput::make('price')->label('Harga (Rp)')->required()->numeric()->integer()->minValue(1)->maxValue(1000000000)->live(onBlur: true),
                TextInput::make('compare_at_price')->label('Harga coret (Rp)')->numeric()->integer()->maxValue(1000000000)->gt('price')
                    ->helperText('Opsional. Harus lebih tinggi dari harga.'),
                TextInput::make('weight_grams')->label('Berat (gram)')->required()->numeric()->integer()->minValue(1)->maxValue(30000),
            ]),
            Section::make('Varian (ukuran & warna)')->schema([
                Repeater::make('variants')->hiddenLabel()->required()->minItems(1)->maxItems(60)->addActionLabel('Tambah varian')->columns(5)
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        $combos = collect($value)->map(fn ($row) => mb_strtolower(trim((string) ($row['size'] ?? ''))).'|'.mb_strtolower(trim((string) ($row['color'] ?? ''))));
                        if ($combos->count() !== $combos->unique()->count()) {
                            $fail('Kombinasi ukuran dan warna tidak boleh dobel.');
                        }
                    }])
                    ->schema([
                        Hidden::make('id'),
                        TextInput::make('size')->label('Ukuran')->required()->maxLength(20),
                        TextInput::make('color')->label('Warna')->required()->maxLength(40),
                        TextInput::make('color_hex')->label('Kode warna')->placeholder('#000000')->rule('regex:/^#[0-9a-fA-F]{6}$/'),
                        TextInput::make('stock')->label('Stok')->required()->numeric()->integer()->minValue(0)->maxValue(100000)->default(0),
                        TextInput::make('price_override')->label('Harga khusus (Rp)')->numeric()->integer()->minValue(1)->maxValue(1000000000),
                    ]),
            ]),
            Section::make('Foto')->schema([
                FileUpload::make('images')->label('Foto produk (maks. '.Product::MAX_IMAGES.')')->multiple()->image()->storeFiles(false)->disk('local')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)->maxFiles(Product::MAX_IMAGES)
                    ->required(fn (string $operation) => $operation === 'create')->minFiles(fn (string $operation) => $operation === 'create' ? 1 : 0),
                CheckboxList::make('remove_images')->label('Hapus foto yang sudah ada')->visibleOn('edit')->allowHtml()->live()->columns(6)
                    ->options(fn (?Product $record) => $record ? $record->images->mapWithKeys(fn ($image) => [$image->id => new HtmlString('<img src="'.e($image->url).'" alt="" style="width:5rem;height:5rem;object-fit:cover;border-radius:.25rem">')])->all() : []),
            ]),
            Section::make('Size chart (opsional)')->collapsed()->schema([
                Textarea::make('size_chart')->hiddenLabel()->rows(5)->maxLength(5000)
                    ->helperText('Satu baris per ukuran, sel dipisah koma. Baris pertama adalah judul kolom.')
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (is_string($value) && trim($value) !== '' && ! SizeChart::isValidText($value)) {
                            $fail('Size chart harus berisi baris judul dan minimal satu baris data, dengan jumlah kolom yang sama di setiap baris.');
                        }
                    }]),
            ]),
        ];
    }

    /**
     * Form values to ProductService arguments.
     *
     * @param  array<string, mixed>  $data
     * @return array{attributes: array<string, mixed>, variants: list<array<string, mixed>>, images: list<UploadedFile>, removed: list<int>, sizeChart: ?string}
     */
    public static function split(array $data): array
    {
        return [
            'attributes' => collect($data)->only(['category_id', 'brand_id', 'gender', 'title', 'short_description', 'full_description', 'material', 'price', 'compare_at_price', 'weight_grams'])->all(),
            'variants' => collect($data['variants'] ?? [])->map(fn (array $row) => array_filter($row, fn ($v) => $v !== null && $v !== ''))->values()->all(),
            'images' => array_values(array_filter((array) ($data['images'] ?? []))),
            'removed' => array_map('intval', (array) ($data['remove_images'] ?? [])),
            'sizeChart' => $data['size_chart'] ?? null,
        ];
    }

    /**
     * Existing product to form values (images are never preloaded; they are listed for removal instead).
     *
     * @return array<string, mixed>
     */
    public static function fill(Product $product): array
    {
        $product->load('activeVariants', 'sizeChart');

        return [
            ...$product->only(['category_id', 'brand_id', 'title', 'short_description', 'full_description', 'material', 'price', 'compare_at_price', 'weight_grams']),
            'gender' => $product->gender->value,
            'variants' => $product->activeVariants->map(fn ($v) => $v->only(['id', 'size', 'color', 'color_hex', 'stock', 'price_override']))->all(),
            'size_chart' => $product->sizeChart?->toText(),
        ];
    }

    /**
     * A product always keeps 1 to MAX_IMAGES photos: the last photo cannot be removed without adding another.
     *
     * @param  array{images: list<mixed>, removed: list<int>}  $parts
     *
     * @throws ValidationException
     */
    public static function assertGalleryStaysValid(?Product $product, array $parts): void
    {
        $remaining = $product?->images()->whereNotIn('id', $parts['removed'])->count() ?? 0;
        $total = $remaining + count($parts['images']);

        if ($total < 1 || $total > Product::MAX_IMAGES) {
            throw ValidationException::withMessages(['data.images' => 'Produk harus memiliki 1 sampai '.Product::MAX_IMAGES.' foto.']);
        }
    }
}
