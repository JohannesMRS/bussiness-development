<?php

namespace App\Filament\Admin\Resources\Categories;

use App\Filament\Admin\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Models\SizeChart;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Categories with their default size chart (products can still override it with their own). */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'Kategori';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama kategori')->required()->maxLength(100),
            TextInput::make('slug')->label('Slug')->maxLength(100)
                ->helperText('Kosongkan untuk dibuat otomatis dari nama.')
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (?string $state, callable $get) => Str::slug($state ?: (string) $get('name'))),
            Textarea::make('size_chart')->label('Size chart bawaan')->rows(6)->maxLength(5000)
                ->helperText('Satu baris per ukuran, sel dipisah koma. Baris pertama adalah judul kolom. Contoh: EU, Panjang kaki (cm)')
                ->formatStateUsing(fn (?string $state, ?Category $record) => $record?->sizeChart?->toText() ?? $state)
                ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! SizeChart::isValidText($value)) {
                        $fail('Size chart harus berisi baris judul dan minimal satu baris data, dengan jumlah kolom yang sama di setiap baris.');
                    }
                }]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('products')->with('sizeChart'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->color('gray'),
                IconColumn::make('sizeChart')->label('Size chart')->boolean()->getStateUsing(fn (Category $record) => $record->sizeChart !== null),
                TextColumn::make('products_count')->label('Produk')->numeric()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Category $record, array $data) => static::save($record, $data)),
                DeleteAction::make()->action(function (Category $record, DeleteAction $action): void {
                    if ($record->products()->exists()) {
                        $action->failureNotificationTitle("Kategori {$record->name} masih dipakai produk, jadi tidak bisa dihapus.")->failure();

                        return;
                    }

                    DB::transaction(function () use ($record): void {
                        $record->sizeChart()->delete();
                        $record->delete();
                    });
                    $action->success();
                }),
            ]);
    }

    /** @param array<string, mixed> $data */
    public static function save(Category $category, array $data): Category
    {
        DB::transaction(function () use ($category, $data): void {
            $category->fill(['name' => $data['name'], 'slug' => $data['slug'] ?: Str::slug($data['name'])])->save();
            $chart = SizeChart::parseText($data['size_chart'] ?? null);
            $chart === null ? $category->sizeChart()->delete() : $category->sizeChart()->updateOrCreate([], $chart);
        });

        return $category;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
