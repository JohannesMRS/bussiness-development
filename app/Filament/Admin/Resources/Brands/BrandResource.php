<?php

namespace App\Filament\Admin\Resources\Brands;

use App\Filament\Admin\Resources\Brands\Pages\ManageBrands;
use App\Models\Brand;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $modelLabel = 'brand';

    protected static ?string $pluralModelLabel = 'Brand';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama brand')->required()->maxLength(100)
                ->rules([fn (?Brand $record) => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                    $exists = Brand::where('slug', Str::slug((string) $value))->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))->exists();
                    if ($exists) {
                        $fail('Brand dengan nama ini sudah ada.');
                    }
                }]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('products'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->color('gray'),
                TextColumn::make('products_count')->label('Produk')->numeric()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data) => $data + ['slug' => Str::slug($data['name'])]),
                DeleteAction::make()->action(function (Brand $record, DeleteAction $action): void {
                    if ($record->products()->exists()) {
                        $action->failureNotificationTitle("Brand {$record->name} masih dipakai produk, jadi tidak bisa dihapus.")->failure();

                        return;
                    }

                    $record->delete();
                    $action->success();
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBrands::route('/')];
    }
}
