<?php

namespace App\Filament\Admin\Resources\Vouchers;

use App\Enums\VoucherType;
use App\Filament\Admin\Resources\Vouchers\Pages\ManageVouchers;
use App\Models\Voucher;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Platform-funded discount codes (the seller's balance is never reduced by a voucher). */
class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $modelLabel = 'voucher';

    protected static ?string $pluralModelLabel = 'Voucher';

    protected static string|\UnitEnum|null $navigationGroup = 'Pemasaran';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(40)
                ->dehydrateStateUsing(fn (?string $state) => $state === null ? null : Voucher::normalizeCode($state))
                ->rule('regex:/^\s*[A-Za-z0-9_-]{3,40}\s*$/')->validationMessages(['regex' => 'Kode hanya huruf, angka, - dan _, 3–40 karakter.'])
                ->rules([fn (?Voucher $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $taken = Voucher::where('code', Voucher::normalizeCode((string) $value))->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();
                    if ($taken) {
                        $fail('Kode voucher ini sudah dipakai.');
                    }
                }]),
            TextInput::make('description')->label('Deskripsi')->maxLength(255),
            Select::make('type')->label('Jenis')->options(collect(VoucherType::cases())->mapWithKeys(fn (VoucherType $t) => [$t->value => $t->label()]))->required()->live(),
            TextInput::make('value')->label('Nilai (persen atau rupiah)')->numeric()->integer()->required()->minValue(1)->maxValue(100000000)
                ->rules([fn (callable $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if ($get('type') === VoucherType::Percent->value && (int) $value > 100) {
                        $fail('Voucher persen maksimal 100%.');
                    }
                }]),
            TextInput::make('max_discount')->label('Potongan maksimal (Rp)')->numeric()->integer()->minValue(1)->maxValue(100000000),
            TextInput::make('min_spend')->label('Belanja minimal (Rp)')->numeric()->integer()->minValue(0)->maxValue(1000000000)->default(0),
            TextInput::make('quota')->label('Kuota')->numeric()->integer()->minValue(1)->maxValue(1000000)->helperText('Kosongkan bila tanpa batas.'),
            TextInput::make('per_customer_limit')->label('Batas per pembeli')->numeric()->integer()->required()->minValue(1)->maxValue(100)->default(1),
            DateTimePicker::make('starts_at')->label('Mulai'),
            DateTimePicker::make('ends_at')->label('Berakhir')->after('starts_at'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->weight('bold')->description(fn (Voucher $record) => $record->description),
                TextColumn::make('type')->label('Jenis')->formatStateUsing(fn (VoucherType $state) => $state->label()),
                TextColumn::make('value')->label('Nilai')->formatStateUsing(fn (int $state, Voucher $record) => $record->type === VoucherType::Percent ? $state.'%' : 'Rp '.number_format($state, 0, ',', '.')),
                TextColumn::make('quota')->label('Kuota')->placeholder('Tanpa batas'),
                TextColumn::make('ends_at')->label('Berakhir')->dateTime('d M Y H:i')->timezone('Asia/Jakarta')->placeholder('Tanpa batas'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVouchers::route('/')];
    }
}
