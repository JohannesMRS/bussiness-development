<?php

namespace App\Filament\Seller\Resources\Payouts\Pages;

use App\Filament\Seller\Resources\Payouts\PayoutResource;
use App\Filament\Seller\Widgets\BalanceStats;
use App\Filament\Support\Rupiah;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;

class ManagePayouts extends ManageRecords
{
    protected static string $resource = PayoutResource::class;

    protected function getHeaderWidgets(): array
    {
        return [BalanceStats::class];
    }

    protected function getHeaderActions(): array
    {
        $seller = auth()->user();
        $hasAccount = $seller->hasPayoutAccount();
        $minimum = (int) config('marketplace.min_payout');

        return [
            Action::make('requestPayout')->label('Ajukan pencairan')
                ->modalDescription(fn () => 'Bisa dicairkan: '.Rupiah::format(app(SellerLedger::class)->available($seller)).'. Minimal '.Rupiah::format($minimum).'.'
                    .($hasAccount ? " Dikirim ke {$seller->payout_bank_name} {$seller->payout_account_number} a.n. {$seller->payout_account_name} (ubah di Profil)." : ' Rekening yang diisi di sini disimpan untuk pencairan berikutnya.'))
                ->schema([
                    TextInput::make('amount')->label('Jumlah (Rp)')->required()->numeric()->integer()->minValue(1)->maxValue(1000000000),
                    ...($hasAccount ? [] : [
                        TextInput::make('bank_name')->label('Nama bank')->required()->maxLength(100),
                        TextInput::make('account_name')->label('Nama pemilik rekening')->required()->maxLength(150),
                        TextInput::make('account_number')->label('Nomor rekening')->required()->rule('regex:/^[0-9 -]{5,50}$/'),
                    ]),
                ])
                ->action(function (array $data, Action $action) use ($seller, $hasAccount): void {
                    $account = $hasAccount
                        ? ['bank_name' => $seller->payout_bank_name, 'account_name' => $seller->payout_account_name, 'account_number' => $seller->payout_account_number]
                        : ['bank_name' => $data['bank_name'], 'account_name' => $data['account_name'], 'account_number' => $data['account_number']];

                    try {
                        app(PayoutService::class)->request($seller, ['amount' => (int) $data['amount'], ...$account]);
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                        $action->halt();
                    }

                    if (! $hasAccount) {
                        $seller->forceFill([
                            'payout_bank_name' => $account['bank_name'],
                            'payout_account_name' => $account['account_name'],
                            'payout_account_number' => $account['account_number'],
                        ])->save();
                    }

                    Notification::make()->success()->title('Pengajuan pencairan dikirim ke admin.')->send();
                }),
        ];
    }
}
