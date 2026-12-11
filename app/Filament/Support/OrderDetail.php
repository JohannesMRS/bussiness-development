<?php

namespace App\Filament\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

/** Read-only order detail (items, totals, shipping) shared by the admin and seller panels. */
class OrderDetail
{
    /** @return list<Section> */
    public static function sections(): array
    {
        return [
            Section::make('Pesanan')->columns(3)->schema([
                TextEntry::make('code')->label('Kode')->copyable(),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Completed => 'success',
                        OrderStatus::Cancelled, OrderStatus::Expired => 'danger',
                        OrderStatus::PendingPayment => 'gray',
                        default => 'warning',
                    }),
                TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->timezone('Asia/Jakarta'),
                TextEntry::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->placeholder('–'),
                TextEntry::make('tracking_number')->label('Resi')->placeholder('–')->copyable(),
                TextEntry::make('completed_at')->label('Selesai')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->placeholder('–'),
                TextEntry::make('cancellation_reason')->label('Alasan pembatalan')->visible(fn (Order $record) => $record->cancelled_at !== null)->columnSpanFull(),
            ]),
            Section::make('Barang')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(5)->schema([
                    TextEntry::make('product_title')->label('Produk')->columnSpan(2)
                        ->formatStateUsing(fn ($state, $record) => "{$state} ({$record->size}, {$record->color})"),
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('unit_price')->label('Harga')->formatStateUsing(fn ($state) => Rupiah::format($state)),
                    TextEntry::make('quantity')->label('Jumlah')->suffix(fn ($record) => ' = '.Rupiah::format($record->line_total)),
                ]),
            ]),
            Section::make('Ringkasan')->columns(2)->schema([
                TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextEntry::make('shipping_cost')->label('Ongkir')
                    ->formatStateUsing(fn ($state, Order $record) => Rupiah::format($state).' · '.$record->courier_name.' '.$record->courier_service.', '.number_format($record->weight_grams, 0, ',', '.').' g'),
                TextEntry::make('discount')->label('Diskon voucher (ditanggung platform)')->formatStateUsing(fn ($state) => Rupiah::format($state))->visible(fn (Order $record) => $record->discount > 0),
                TextEntry::make('commission_amount')->label('Komisi platform')
                    ->formatStateUsing(fn ($state, Order $record) => '−'.Rupiah::format($state).' ('.($record->commission_bp / 100).'%)'),
                TextEntry::make('seller_net')->label('Pendapatan seller')->weight('bold')->formatStateUsing(fn ($state) => Rupiah::format($state)),
            ]),
            Section::make('Alamat kirim')->schema([
                // The address is an array: build one string from the record, or Filament formats each array value as a separate line.
                TextEntry::make('shipping_address_text')->hiddenLabel()
                    ->state(function (Order $record): string {
                        $a = $record->checkout?->shipping_address ?? [];

                        return ($a['recipient_name'] ?? '').' · '.($a['phone'] ?? '')."\n".($a['street'] ?? '').', '.($a['destination_label'] ?? '').' '.($a['postal_code'] ?? '');
                    })->extraAttributes(['style' => 'white-space:pre-line']),
            ]),
        ];
    }
}
