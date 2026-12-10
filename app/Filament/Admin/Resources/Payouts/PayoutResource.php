<?php

namespace App\Filament\Admin\Resources\Payouts;

use App\Enums\PayoutStatus;
use App\Filament\Admin\Resources\Payouts\Pages\ManagePayouts;
use App\Models\Payout;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Manual seller payouts: the admin transfers the money, then records the proof (which debits the seller ledger). */
class PayoutResource extends Resource
{
    protected static ?string $model = Payout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'pencairan';

    protected static ?string $pluralModelLabel = 'Pencairan';

    protected static ?string $slug = 'pencairan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 10;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = Payout::where('status', PayoutStatus::Requested)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('seller'))
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->sortable(),
                TextColumn::make('seller.bussiness_name')->label('Toko')->searchable()->description(fn (Payout $record) => $record->seller->name),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()->formatStateUsing(fn (int $state) => 'Rp '.number_format($state, 0, ',', '.')),
                TextColumn::make('bank_name')->label('Rekening')->description(fn (Payout $record) => $record->account_number.' · '.$record->account_name),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (PayoutStatus $state) => $state->label())
                    ->color(fn (PayoutStatus $state) => match ($state) {
                        PayoutStatus::Paid => 'success',
                        PayoutStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('note')->label('Catatan')->placeholder('–')->wrap()->limit(60),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(collect(PayoutStatus::cases())->mapWithKeys(fn (PayoutStatus $s) => [$s->value => $s->label()]))
                    ->default(PayoutStatus::Requested->value),
            ])
            ->recordActions([
                Action::make('pay')->label('Tandai ditransfer')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Payout $record) => $record->status === PayoutStatus::Requested)
                    ->modalDescription(fn (Payout $record) => 'Saldo seller saat ini: Rp '.number_format(app(SellerLedger::class)->balance($record->seller), 0, ',', '.').'. Transfer dulu secara manual, lalu unggah buktinya.')
                    ->schema([
                        FileUpload::make('proof')->label('Bukti transfer')->required()->disk('local')->storeFiles(false)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])->maxSize(4096),
                        Textarea::make('note')->label('Catatan (opsional)')->maxLength(500)->rows(2),
                    ])
                    ->action(function (Payout $record, array $data): void {
                        try {
                            app(PayoutService::class)->markPaid($record, auth()->user(), $data['proof'], $data['note'] ?? null);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                            return;
                        }
                        Notification::make()->success()->title('Pencairan ditandai sudah ditransfer.')->send();
                    }),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Payout $record) => $record->status === PayoutStatus::Requested)
                    ->schema([Textarea::make('note')->label('Alasan penolakan')->required()->maxLength(500)->rows(3)])
                    ->action(function (Payout $record, array $data): void {
                        try {
                            app(PayoutService::class)->reject($record, auth()->user(), $data['note']);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                            return;
                        }
                        Notification::make()->success()->title('Pencairan ditolak.')->send();
                    }),
                Action::make('proof')->label('Bukti transfer')->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
                    ->visible(fn (Payout $record) => $record->proof_path !== null)
                    ->url(fn (Payout $record) => route('admin.payouts.proof', $record), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayouts::route('/')];
    }
}
