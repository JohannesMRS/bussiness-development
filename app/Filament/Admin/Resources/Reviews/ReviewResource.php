<?php

namespace App\Filament\Admin\Resources\Reviews;

use App\Filament\Admin\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Moderation: reviews are hidden, never deleted, so the buyer's one review per purchase stays used. */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $modelLabel = 'ulasan';

    protected static ?string $pluralModelLabel = 'Ulasan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pemasaran';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')->label('Produk')->searchable(),
                TextColumn::make('user.name')->label('Pembeli'),
                TextColumn::make('rating')->label('Bintang')->formatStateUsing(fn (int $state) => $state.' / 5')->sortable(),
                TextColumn::make('body')->label('Ulasan')->limit(80)->wrap(),
                TextColumn::make('hidden_at')->label('Status')->badge()
                    ->getStateUsing(fn (Review $record) => $record->hidden_at === null ? 'Tampil' : 'Disembunyikan')
                    ->color(fn (string $state) => $state === 'Tampil' ? 'success' : 'danger'),
            ])
            ->filters([
                TernaryFilter::make('hidden')->label('Disembunyikan')->queries(
                    true: fn ($query) => $query->whereNotNull('hidden_at'),
                    false: fn ($query) => $query->whereNull('hidden_at'),
                    blank: fn ($query) => $query,
                ),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (Review $record) => $record->hidden_at === null ? 'Sembunyikan' : 'Tampilkan')
                    ->icon(fn (Review $record) => $record->hidden_at === null ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
                    ->color('gray')
                    ->action(function (Review $record): void {
                        $record->hidden_at = $record->hidden_at === null ? now() : null;
                        $record->save();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
