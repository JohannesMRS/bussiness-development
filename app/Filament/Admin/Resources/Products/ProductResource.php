<?php

namespace App\Filament\Admin\Resources\Products;

use App\Filament\Admin\Resources\Products\Pages\CreateProduct;
use App\Filament\Admin\Resources\Products\Pages\EditProduct;
use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Filament\Support\ProductForm;
use App\Filament\Support\Rupiah;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?string $slug = 'produk';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = Product::where('status', Product::STATUS_PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Produk menunggu persetujuan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ProductForm::sections(withSeller: true));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['seller', 'category', 'images', 'activeVariants']))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('thumb')->label('')->getStateUsing(fn (Product $record) => $record->images->first()?->url)->square(),
                TextColumn::make('title')->label('Produk')->searchable()->sortable()->description(fn (Product $record) => $record->category?->name),
                TextColumn::make('seller.bussiness_name')->label('Toko')->searchable(),
                TextColumn::make('price')->label('Harga')->sortable()->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextColumn::make('stock')->label('Stok')->getStateUsing(fn (Product $record) => $record->activeVariants->sum('stock')),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        Product::STATUS_APPROVED => 'Disetujui',
                        Product::STATUS_REJECTED => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state) => match ($state) {
                        Product::STATUS_APPROVED => 'success',
                        Product::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('is_featured')->label('Rekomendasi')->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    Product::STATUS_PENDING => 'Menunggu',
                    Product::STATUS_APPROVED => 'Disetujui',
                    Product::STATUS_REJECTED => 'Ditolak',
                ]),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Product $record) => $record->status !== Product::STATUS_APPROVED)
                    ->action(function (Product $record): void {
                        $record->forceFill(['status' => Product::STATUS_APPROVED, 'rejection_reason' => null])->save();
                        Notification::make()->success()->title('Produk disetujui.')->send();
                    }),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Product $record) => $record->status !== Product::STATUS_REJECTED)
                    ->schema([Textarea::make('rejection_reason')->label('Alasan penolakan (terlihat oleh seller)')->required()->maxLength(5000)->rows(3)])
                    ->action(function (Product $record, array $data): void {
                        $record->forceFill(['status' => Product::STATUS_REJECTED, 'rejection_reason' => $data['rejection_reason']])->save();
                        Notification::make()->success()->title('Produk ditolak.')->send();
                    }),
                Action::make('featured')->label(fn (Product $record) => $record->is_featured ? 'Cabut rekomendasi' : 'Rekomendasikan')
                    ->icon(Heroicon::OutlinedSparkles)->color('gray')
                    ->action(function (Product $record): void {
                        $record->is_featured = ! $record->is_featured;
                        $record->save();
                        Notification::make()->success()->title('Status rekomendasi produk diperbarui.')->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->using(function (Product $record): void {
                    app(ProductService::class)->delete($record);
                }),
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
