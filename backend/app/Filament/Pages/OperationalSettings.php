<?php

namespace App\Filament\Pages;

use App\Services\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

class OperationalSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Operasional';

    protected static ?string $title = 'Pengaturan Operasional';

    protected string $view = 'filament.pages.operational-settings';

    public ?array $data = [];

    public function mount(Settings $settings): void
    {
        $values = $settings->all();
        $values['closed_dates'] = array_map(fn ($d) => ['date' => $d], $values['closed_dates']);
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $time = fn (string $name, string $label) => TextInput::make($name)->label($label)->type('time')->required()->regex('/^\d{2}:\d{2}$/');

        return $schema->statePath('data')->components([
            Section::make('Pemesanan')->columns(3)->schema([
                CheckboxList::make('operational_days')->label('Hari operasional')->required()->columns(4)->columnSpanFull()
                    ->options([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu']),
                $time('cutoff_time', 'Cut-off H-1'),
                TextInput::make('payment_minutes')->label('Batas bayar (menit)')->integer()->minValue(5)->maxValue(1440)->required(),
                TextInput::make('booking_days_ahead')->label('Bisa pesan sampai (hari)')->integer()->minValue(1)->maxValue(60)->required(),
            ]),
            Section::make('Slot pengiriman')->schema([
                Repeater::make('slots')->hiddenLabel()->columns(3)->minItems(1)->reorderable(false)->addActionLabel('Tambah slot')->schema([
                    TextInput::make('label')->label('Nama')->required()->maxLength(20)->distinct(),
                    $time('start', 'Mulai'),
                    $time('end', 'Selesai'),
                ]),
            ]),
            Section::make('Tanggal libur')->description('Langganan pada tanggal ini digeser otomatis ke akhir paket.')->schema([
                Repeater::make('closed_dates')->hiddenLabel()->defaultItems(0)->addActionLabel('Tambah tanggal')->reorderable(false)->schema([
                    DatePicker::make('date')->label('Tanggal')->required()->distinct(),
                ]),
            ]),
        ]);
    }

    public function save(Settings $settings): void
    {
        $data = $this->form->getState();
        $data['operational_days'] = array_values(array_map('intval', $data['operational_days']));
        $data['closed_dates'] = array_values(array_map(fn ($r) => substr($r['date'], 0, 10), $data['closed_dates'] ?? []));
        // Kunci slot lama dipertahankan karena dipakai pesanan yang sudah ada.
        $known = collect($settings->get('slots'))->pluck('key', 'label');
        $data['slots'] = array_values(array_map(fn ($s) => ['key' => $known[$s['label']] ?? Str::slug($s['label']), ...$s], $data['slots']));
        $settings->put($data);

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('save')->label('Simpan')->action('save')];
    }
}
