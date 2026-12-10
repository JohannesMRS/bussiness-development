<?php

namespace App\Filament\Admin\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Filament\Support\Rupiah;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancel')->label('Batalkan pesanan')->color('danger')
                ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::Paid, OrderStatus::Processing], true))
                ->modalDescription(fn (Order $record) => 'Stok dikembalikan otomatis. Refund '.Rupiah::format($record->subtotal + $record->shipping_cost - $record->discount).' dilakukan manual ke customer.')
                ->schema([Textarea::make('reason')->label('Alasan pembatalan (terlihat oleh customer)')->required()->maxLength(500)->rows(3)])
                ->action(function (Order $record, array $data): void {
                    try {
                        app(OrderStatusService::class)->transition($record, OrderStatus::Cancelled, auth()->user(), ['reason' => $data['reason']]);
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                        return;
                    }
                    $this->record->refresh();
                    Notification::make()->success()->title('Pesanan dibatalkan dan stok dikembalikan. Kembalikan dana ke customer secara manual.')->send();
                }),
        ];
    }
}
