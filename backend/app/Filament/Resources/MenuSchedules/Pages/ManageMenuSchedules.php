<?php

namespace App\Filament\Resources\MenuSchedules\Pages;

use App\Filament\Resources\MenuSchedules\MenuScheduleResource;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Services\OperationalCalendar;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageMenuSchedules extends ManageRecords
{
    protected static string $resource = MenuScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('bulk')->label('Jadwalkan banyak')->icon('heroicon-o-calendar')->color('gray')
                ->schema([
                    DatePicker::make('from')->label('Dari')->default(today()->addDay())->required(),
                    DatePicker::make('to')->label('Sampai')->required()->afterOrEqual('from'),
                    Select::make('menus')->label('Menu')->multiple()->required()->options(fn () => Menu::where('is_active', true)->orderBy('name')->pluck('name', 'id')),
                    TextInput::make('quota')->label('Kuota per menu per hari')->integer()->minValue(0),
                ])
                ->action(function (array $data, OperationalCalendar $calendar) {
                    $count = 0;
                    // Maksimal 92 hari sekali proses.
                    for ($d = CarbonImmutable::parse($data['from']), $i = 0; $d->lte($data['to']) && $i < 92; $d = $d->addDay(), $i++) {
                        if (! $calendar->isOperational($d)) {
                            continue;
                        }
                        foreach ($data['menus'] as $id) {
                            $count += (int) MenuSchedule::firstOrCreate(['menu_id' => $id, 'date' => $d->toDateString()], ['quota' => $data['quota'] ?? null])->wasRecentlyCreated;
                        }
                    }
                    Notification::make()->success()->title("{$count} jadwal ditambahkan")->send();
                }),
        ];
    }
}
