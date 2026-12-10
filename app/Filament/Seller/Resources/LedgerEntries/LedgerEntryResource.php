<?php

namespace App\Filament\Seller\Resources\LedgerEntries;

use App\Enums\LedgerEntryType;
use App\Filament\Seller\Resources\LedgerEntries\Pages\ManageLedgerEntries;
use App\Filament\Support\Rupiah;
use App\Models\SellerLedgerEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read-only balance history: credits from completed orders, debits from paid payouts. */
class LedgerEntryResource extends Resource
{
    protected static ?string $model = SellerLedgerEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $modelLabel = 'mutasi';

    protected static ?string $pluralModelLabel = 'Mutasi saldo';

    protected static ?string $slug = 'mutasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 40;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('seller_id', auth()->id());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->timezone('Asia/Jakarta'),
                TextColumn::make('description')->label('Keterangan')->wrap(),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()
                    ->formatStateUsing(fn ($state, SellerLedgerEntry $record) => ($record->type === LedgerEntryType::Debit ? '−' : '+').Rupiah::format($state))
                    ->color(fn (SellerLedgerEntry $record) => $record->type === LedgerEntryType::Debit ? 'danger' : 'success'),
                TextColumn::make('balance_after')->label('Saldo')->alignEnd()->formatStateUsing(fn ($state) => Rupiah::format($state)),
            ])
            ->emptyStateHeading('Belum ada mutasi');
    }

    public static function getPages(): array
    {
        return ['index' => ManageLedgerEntries::route('/')];
    }
}
