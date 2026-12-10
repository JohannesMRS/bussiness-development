<?php

namespace App\Filament\Seller\Resources\Payouts;

use App\Enums\PayoutStatus;
use App\Filament\Seller\Resources\Payouts\Pages\ManagePayouts;
use App\Filament\Support\Rupiah;
use App\Models\Payout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Balance and payout requests of the signed-in seller (the admin transfers by hand and uploads the proof). */
class PayoutResource extends Resource
{
    protected static ?string $model = Payout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'pencairan';

    protected static ?string $pluralModelLabel = 'Saldo & pencairan';

    protected static ?string $slug = 'saldo';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 30;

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
            ->heading('Riwayat pencairan')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->timezone('Asia/Jakarta'),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextColumn::make('bank_name')->label('Rekening')->description(fn (Payout $record) => $record->account_number.' · '.$record->account_name),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (PayoutStatus $state) => $state->label())
                    ->color(fn (PayoutStatus $state) => match ($state) {
                        PayoutStatus::Paid => 'success',
                        PayoutStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('note')->label('Catatan admin')->placeholder('–')->wrap(),
            ])
            ->emptyStateHeading('Belum ada pencairan')
            ->emptyStateDescription('Saldo masuk saat pesanan selesai. Ajukan pencairan dari tombol di atas.')
            ->recordActions([
                Action::make('proof')->label('Bukti transfer')->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
                    ->visible(fn (Payout $record) => $record->proof_path !== null)
                    ->url(fn (Payout $record) => route('seller.balance.proof', $record->id), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayouts::route('/')];
    }
}
