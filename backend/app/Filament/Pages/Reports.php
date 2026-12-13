<?php

namespace App\Filament\Pages;

use App\Services\ReportService;
use App\Support\Excel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan Penjualan';

    protected string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        $this->from = today()->startOfMonth()->toDateString();
        $this->to = today()->toDateString();
    }

    public function updated(): void
    {
        $this->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']], ['to.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Ekspor Excel')->icon('heroicon-o-arrow-down-tray')->action(function () {
                ['sales' => $s, 'top' => $top] = $this->data();

                return Excel::download("laporan-{$this->from}-{$this->to}.xlsx", [
                    'Ringkasan' => [
                        ['Periode', "{$this->from} s/d {$this->to}"], ['Omzet bersih', $s['total']], ['Satuan', $s['single']],
                        ['Langganan', $s['subscription']], ['Pesanan dibayar', $s['orders']], ['Pelanggan aktif', $s['customers']],
                    ],
                    'Harian' => [['Tanggal', 'Pesanan', 'Omzet'], ...$s['daily']->map(fn ($d) => array_values($d))->all()],
                    'Menu terlaris' => [['Menu', 'Porsi'], ...$top->map(fn ($m) => [$m->name, (int) $m->qty])->all()],
                ]);
            }),
        ];
    }

    private function data(): array
    {
        $service = app(ReportService::class);
        $range = [Carbon::parse($this->from), Carbon::parse($this->to)];

        return ['sales' => $service->sales(...$range), 'top' => $service->topMenus(...$range)];
    }

    protected function getViewData(): array
    {
        return $this->data();
    }
}
