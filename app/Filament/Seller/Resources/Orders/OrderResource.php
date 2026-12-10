<?php

namespace App\Filament\Seller\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Seller\Resources\Orders\Pages\ListOrders;
use App\Filament\Seller\Resources\Orders\Pages\ViewOrder;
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

/** Incoming orders for the signed-in seller. Unpaid and expired orders are not shown: there is nothing to do yet. */
class OrderResource extends Resource
{
    public const VISIBLE = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::Cancelled];

    protected static ?string $model = Order::class;

    protected static ?string $recordRouteKeyName = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static ?string $slug = 'pesanan';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('seller_id', auth()->id())->whereIn('status', self::VISIBLE);
    }

    public static function getNavigationBadge(): ?string
    {
        $todo = Order::where('seller_id', auth()->id())->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->count();

        return $todo > 0 ? (string) $todo : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Perlu diproses atau dikirim';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components(OrderDetail::sections());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('items'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono'),
                TextColumn::make('items_count')->label('Barang')->suffix(' item'),
                TextColumn::make('seller_net')->label('Pendapatan')->alignEnd()->formatStateUsing(fn ($state) => Rupiah::format($state)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Completed => 'success',
                        OrderStatus::Cancelled => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(collect(self::VISIBLE)->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([ViewAction::make()->label('Buka')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
