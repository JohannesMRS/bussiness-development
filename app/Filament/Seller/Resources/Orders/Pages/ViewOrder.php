<?php

namespace App\Filament\Seller\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Seller\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('process')->label('Proses pesanan')
                ->visible(fn (Order $record) => $record->status === OrderStatus::Paid)
                ->requiresConfirmation()->modalDescription('Tandai pesanan ini sedang disiapkan.')
                ->action(fn (Order $record) => $this->move($record, OrderStatus::Processing, [], 'Pesanan diproses.')),
            Action::make('ship')->label('Tandai dikirim')
                ->visible(fn (Order $record) => $record->status === OrderStatus::Processing)
                ->schema([TextInput::make('tracking_number')->label('Nomor resi')->required()->maxLength(100)])
                ->action(fn (Order $record, array $data) => $this->move($record, OrderStatus::Shipped, ['tracking_number' => trim($data['tracking_number'])], 'Pesanan ditandai dikirim.')),
        ];
    }

    /** @param array<string, string> $data */
    private function move(Order $order, OrderStatus $to, array $data, string $message): void
    {
        try {
            app(OrderStatusService::class)->transition($order, $to, auth()->user(), $data);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

            return;
        }

        $this->record->refresh();
        Notification::make()->success()->title($message)->send();
    }
}
