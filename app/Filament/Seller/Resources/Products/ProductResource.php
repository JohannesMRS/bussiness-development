<?php

namespace App\Filament\Seller\Resources\Products;

use App\Filament\Seller\Resources\Products\Pages\CreateProduct;
use App\Filament\Seller\Resources\Products\Pages\EditProduct;
use App\Filament\Seller\Resources\Products\Pages\ListProducts;
use App\Filament\Support\ProductForm;
use App\Filament\Support\Rupiah;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** The seller's own products. New products and reviewed changes go to the admin for approval. */
class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'Produk saya';

    protected static ?string $slug = 'produk';

    protected static ?int $navigationSort = 10;

    /** Another seller's product simply does not exist here (404). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ProductForm::sections(withSeller: false));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'images', 'activeVariants']))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('thumb')->label('')->getStateUsing(fn (Product $record) => $record->images->first()?->url)->square(),
                TextColumn::make('title')->label('Produk')->searchable()->sortable()->description(fn (Product $record) => $record->category?->name),
                TextColumn::make('price')->label('Harga')->sortable()->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextColumn::make('stock')->label('Stok')->getStateUsing(fn (Product $record) => $record->activeVariants->sum('stock')),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        Product::STATUS_APPROVED => 'Tayang',
                        Product::STATUS_REJECTED => 'Ditolak',
                        default => 'Menunggu persetujuan',
                    })
                    ->color(fn (string $state) => match ($state) {
                        Product::STATUS_APPROVED => 'success',
                        Product::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->description(fn (Product $record) => $record->status === Product::STATUS_REJECTED ? 'Alasan: '.$record->rejection_reason : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    Product::STATUS_PENDING => 'Menunggu persetujuan',
                    Product::STATUS_APPROVED => 'Tayang',
                    Product::STATUS_REJECTED => 'Ditolak',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->using(fn (Product $record) => app(ProductService::class)->delete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
