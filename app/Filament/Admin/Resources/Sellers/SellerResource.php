<?php

namespace App\Filament\Admin\Resources\Sellers;

use App\Filament\Admin\Resources\Sellers\Pages\CreateSeller;
use App\Filament\Admin\Resources\Sellers\Pages\EditSeller;
use App\Filament\Admin\Resources\Sellers\Pages\ListSellers;
use App\Models\User;
use App\Services\Seller\SellerApplicationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class SellerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $modelLabel = 'seller';

    protected static ?string $pluralModelLabel = 'Seller';

    protected static ?string $slug = 'seller';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', User::ROLE_SELLER);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = User::sellers()->where('seller_status', User::SELLER_PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pendaftaran menunggu persetujuan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun')->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')->label('Kata sandi')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->rule(Password::defaults())->confirmed()
                    ->visibleOn('create')->dehydrated(fn (?string $state) => filled($state)),
                TextInput::make('password_confirmation')->label('Ulangi kata sandi')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')->visibleOn('create')->dehydrated(false),
            ]),
            Section::make('Toko')->columns(2)->schema([
                TextInput::make('bussiness_name')->label('Nama toko')->required()->maxLength(255),
                TextInput::make('whatsapp_number')->label('Nomor WhatsApp')->required()->tel()
                    ->dehydrateStateUsing(fn (?string $state) => $state === null ? null : User::normalizeWhatsappNumber($state))
                    ->rule('regex:/^(0|62|\+62)?8[0-9\s\-]{7,14}$/')
                    ->helperText('Contoh: 0812 3456 7890. Disimpan dalam format 62812…'),
                Textarea::make('bussiness_description')->label('Deskripsi toko')->required()->maxLength(5000)->rows(4)->columnSpanFull(),
                TextInput::make('avatar_url')->label('URL avatar')->url()->maxLength(255)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('bussiness_name')->label('Toko')->searchable()->sortable()->description(fn (User $record) => $record->name),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('whatsapp_number')->label('WhatsApp'),
                TextColumn::make('seller_status')->label('Status')->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        User::SELLER_PENDING => 'Menunggu persetujuan',
                        User::SELLER_APPROVED => 'Disetujui',
                        User::SELLER_REJECTED => 'Ditolak',
                        default => '-',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        User::SELLER_APPROVED => 'success',
                        User::SELLER_REJECTED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('email_verified_at')->label('Email terverifikasi')->boolean()->getStateUsing(fn (User $record) => $record->hasVerifiedEmail()),
                ToggleColumn::make('is_active')->label('Aktif')->disabled(fn (User $record) => $record->seller_status !== User::SELLER_APPROVED),
            ])
            ->filters([
                SelectFilter::make('seller_status')->label('Status')->options([
                    User::SELLER_PENDING => 'Menunggu persetujuan',
                    User::SELLER_APPROVED => 'Disetujui',
                    User::SELLER_REJECTED => 'Ditolak',
                ]),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (User $record) => $record->seller_status !== User::SELLER_APPROVED)
                    ->requiresConfirmation()->modalDescription('Seller langsung bisa masuk ke dashboard dan diberi tahu lewat email.')
                    ->action(function (User $record): void {
                        app(SellerApplicationService::class)->approve($record);
                        Notification::make()->success()->title('Seller disetujui. Pemberitahuan dikirim ke emailnya.')->send();
                    }),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (User $record) => $record->seller_status !== User::SELLER_REJECTED)
                    ->schema([Textarea::make('reason')->label('Alasan penolakan')->required()->maxLength(500)->rows(3)])
                    ->modalDescription('Alasan dikirim ke seller lewat email dan tampil di halaman statusnya.')
                    ->action(function (User $record, array $data): void {
                        app(SellerApplicationService::class)->reject($record, $data['reason']);
                        Notification::make()->success()->title('Pendaftaran seller ditolak. Alasan dikirim ke emailnya.')->send();
                    }),
                Action::make('resetPassword')->label('Reset kata sandi')->icon(Heroicon::OutlinedKey)->color('gray')
                    ->schema([
                        TextInput::make('password')->label('Kata sandi baru')->password()->revealable()->required()->rule(Password::defaults())->confirmed(),
                        TextInput::make('password_confirmation')->label('Ulangi kata sandi')->password()->revealable()->required(),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->password = $data['password'];
                        $record->save();
                        Notification::make()->success()->title('Kata sandi seller berhasil direset.')->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellers::route('/'),
            'create' => CreateSeller::route('/create'),
            'edit' => EditSeller::route('/{record}/edit'),
        ];
    }
}
