<?php

namespace App\Filament\Pages;

use App\Services\OperationalCalendar;
use App\Services\ReportService;
use App\Support\Excel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class KitchenRecap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Rekap Dapur';

    protected static ?string $title = 'Rekap Dapur';

    protected string $view = 'filament.pages.kitchen-recap';

    public string $date = '';

    public function mount(OperationalCalendar $calendar): void
    {
        $this->date = $calendar->nextOperational(today())->toDateString();
    }

    public function updatedDate(): void
    {
        $this->validate(['date' => ['required', 'date_format:Y-m-d']]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')->label('Cetak')->icon('heroicon-o-printer')->color('gray')->alpineClickHandler('window.print()'),
            Action::make('export')->label('Ekspor Excel')->icon('heroicon-o-arrow-down-tray')->action(fn () => Excel::download("rekap-dapur-{$this->date}.xlsx", [
                'Rekap Dapur' => [['Slot', 'Menu', 'Porsi'], ...$this->rows()->map(fn ($r) => [$r->slot, $r->name, (int) $r->qty])->all()],
            ])),
        ];
    }

    private function rows()
    {
        return app(ReportService::class)->kitchen($this->date);
    }

    protected function getViewData(): array
    {
        $calendar = app(OperationalCalendar::class);

        return [
            'groups' => $this->rows()->groupBy(fn ($r) => $calendar->slotLabel($r->slot)),
            'dateLabel' => Carbon::parse($this->date)->locale('id')->translatedFormat('l, j F Y'),
            'locked' => now()->gte($calendar->cutoffFor($this->date)),
        ];
    }
}
