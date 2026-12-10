<?php

namespace App\Filament\Admin\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Admin\Resources\Orders\Pages\ListOrders;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Support\OrderDetail;
use App\Filament\Support\Rupiah;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $recordRouteKeyName = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static ?string $slug = 'pesanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 10;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ...OrderDetail::sections(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('seller', 'checkout.customer'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono'),
                TextColumn::make('seller.bussiness_name')->label('Toko')->searchable(),
                TextColumn::make('checkout.customer.name')->label('Pembeli')->placeholder('–'),
                TextColumn::make('total')->label('Total')->alignEnd()
                    ->getStateUsing(fn (Order $record) => Rupiah::format($record->subtotal + $record->shipping_cost - $record->discount)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Completed => 'success',
                        OrderStatus::Cancelled, OrderStatus::Expired => 'danger',
                        OrderStatus::PendingPayment => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
