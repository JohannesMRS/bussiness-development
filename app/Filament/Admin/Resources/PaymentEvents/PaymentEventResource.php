<?php

namespace App\Filament\Admin\Resources\PaymentEvents;

use App\Filament\Admin\Resources\PaymentEvents\Pages\ManagePaymentEvents;
use App\Models\PaymentEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Read-only audit trail of gateway notifications (I-24). */
class PaymentEventResource extends Resource
{
    protected static ?string $model = PaymentEvent::class;

    /** @var array<string, string> */
    public const OUTCOMES = [
        'processed' => 'Diproses',
        'amount_mismatch' => 'Nominal tidak cocok',
        'rejected_signature' => 'Tanda tangan ditolak',
        'unknown_order' => 'Pesanan tak dikenal',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $modelLabel = 'catatan pembayaran';

    protected static ?string $pluralModelLabel = 'Jejak pembayaran';

    protected static ?string $slug = 'jejak-pembayaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 30;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->timezone('Asia/Jakarta')->sortable(),
                TextColumn::make('order_code')->label('Pesanan')->searchable()->fontFamily('mono')->placeholder('–'),
                TextColumn::make('source')->label('Sumber'),
                TextColumn::make('transaction_status')->label('Status')->placeholder('–'),
                TextColumn::make('payment_type')->label('Jenis')->placeholder('–'),
                TextColumn::make('gross_amount')->label('Nominal')->alignEnd()->placeholder('–')
                    ->formatStateUsing(fn (?int $state) => 'Rp '.number_format((int) $state, 0, ',', '.')),
                TextColumn::make('outcome')->label('Hasil')->badge()
                    ->formatStateUsing(fn (string $state) => self::OUTCOMES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'processed' ? 'success' : 'danger'),
            ])
            ->filters([SelectFilter::make('outcome')->label('Hasil')->options(self::OUTCOMES)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentEvents::route('/')];
    }
}
