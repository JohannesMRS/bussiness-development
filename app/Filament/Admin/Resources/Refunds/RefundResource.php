<?php

namespace App\Filament\Admin\Resources\Refunds;

use App\Filament\Admin\Resources\Refunds\Pages\ManageRefunds;
use App\Filament\Support\Rupiah;
use App\Models\Checkout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Money paid into an already-closed checkout that must be returned to the customer by hand. */
class RefundResource extends Resource
{
    protected static ?string $model = Checkout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?string $modelLabel = 'refund';

    protected static ?string $pluralModelLabel = 'Refund';

    protected static ?string $slug = 'refund';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('refund_required_at');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Checkout::whereNotNull('refund_required_at')->whereNull('refund_completed_at')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('customer'))
            ->defaultSort('refund_required_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Checkout')->searchable()->fontFamily('mono'),
                TextColumn::make('customer.name')->label('Pembeli')->placeholder('–'),
                TextColumn::make('grand_total')->label('Dana dikembalikan')->alignEnd()->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextColumn::make('refund_required_at')->label('Perlu refund sejak')->dateTime('d M Y H:i')->timezone('Asia/Jakarta'),
                TextColumn::make('refund_completed_at')->label('Status')->badge()
                    ->getStateUsing(fn (Checkout $record) => $record->refund_completed_at === null ? 'Belum dikembalikan' : 'Selesai')
                    ->color(fn (string $state) => $state === 'Selesai' ? 'success' : 'warning'),
                TextColumn::make('refund_note')->label('Catatan')->placeholder('–')->wrap(),
            ])
            ->recordActions([
                Action::make('complete')->label('Catat sudah dikembalikan')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Checkout $record) => $record->refund_completed_at === null)
                    ->schema([Textarea::make('refund_note')->label('Catatan refund')->required()->maxLength(500)->rows(2)])
                    ->action(function (Checkout $record, array $data): void {
                        $record->refund_completed_at = now();
                        $record->refund_completed_by = auth()->id();
                        $record->refund_note = $data['refund_note'];
                        $record->save();
                        Notification::make()->success()->title("Refund {$record->code} dicatat.")->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRefunds::route('/')];
    }
}
