<?php

namespace App\Filament\Resources\SubscriptionDays;

use App\Actions\GenerateSubscriptionDeliveries;
use App\Enums\DayStatus;
use App\Filament\Support\Guard;
use App\Models\MenuSchedule;
use App\Models\SubscriptionDay;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SubscriptionDayResource extends Resource
{
    protected static ?string $model = \App\Models\SubscriptionDay::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Langganan Perlu Perhatian';

    protected static ?string $pluralModelLabel = 'Langganan Perlu Perhatian';

    protected static ?string $recordTitleAttribute = 'id';

    public static function getNavigationBadge(): ?string
    {
        return (string) (SubscriptionDay::where('status', DayStatus::Attention)->count()) ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['subscription.user.allergens', 'subscription.user.preference'])->where('status', DayStatus::Attention);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, j M Y')->sortable(),
                TextColumn::make('subscription.code')->label('Langganan'),
                TextColumn::make('subscription.user.name')->label('Pelanggan'),
                TextColumn::make('subscription.phone')->label('HP'),
                TextColumn::make('subscription.user.allergens.name')->label('Alergi')->badge()->color('danger')->placeholder('-'),
            ])
            ->filters([

            ])
            ->recordActions([
                Action::make('resolve')->label('Pilihkan menu')->icon('heroicon-o-check')
                    ->modalDescription('Tidak ada menu yang aman atau tersedia saat dipilih otomatis. Hubungi pelanggan sebelum memilihkan menu.')
                    ->schema([Select::make('menu_id')->label('Menu terjadwal')->required()
                        ->options(fn (SubscriptionDay $record) => MenuSchedule::with('menu.allergens')->whereDate('date', $record->date)->get()
                            ->mapWithKeys(fn ($s) => [$s->menu_id => $s->menu->name.($s->menu->allergens->isEmpty() ? '' : ' (alergen: '.$s->menu->allergens->pluck('name')->join(', ').')')]))])
                    ->action(fn (SubscriptionDay $record, array $data, GenerateSubscriptionDeliveries $generate) => Guard::run(fn () => $generate->resolve($record, (int) $data['menu_id']), 'Pengiriman dibuat')),
                Action::make('postpone')->label('Geser ke akhir paket')->color('gray')->requiresConfirmation()
                    ->action(fn (SubscriptionDay $record, GenerateSubscriptionDeliveries $generate) => Guard::run(fn () => $generate->postpone($record), 'Hari digeser')),
            ])
            ->toolbarActions([

            ])->defaultSort('date');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSubscriptionDays::route('/')];
    }
}
