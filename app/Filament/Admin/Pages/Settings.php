<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Platform commission. A change applies to new orders only; existing orders keep the rate they were created with. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?string $title = 'Pengaturan';

    protected static ?string $slug = 'pengaturan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['commission_percent' => Setting::commissionBp() / 100]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Komisi platform')->description('Berlaku untuk pesanan baru. Pesanan lama tetap memakai komisi saat dibuat.')->schema([
                TextInput::make('commission_percent')->label('Komisi (%)')->required()->numeric()->minValue(0)->maxValue(50)
                    ->rule('decimal:0,2')->step(0.01)->suffix('%'),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        Setting::put(Setting::COMMISSION_BP, (string) (int) round((float) $data['commission_percent'] * 100));

        Notification::make()->success()->title('Komisi diperbarui. Berlaku untuk pesanan baru.')->send();
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Simpan')->submit('save')];
    }
}
