<?php

namespace App\Filament\Resources\MenuSchedules;

use App\Filament\Support\SafeDelete;
use App\Models\MenuSchedule;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MenuScheduleResource extends Resource
{
    protected static ?string $model = \App\Models\MenuSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Jadwal Menu';

    protected static ?string $pluralModelLabel = 'Jadwal Menu';

    protected static ?string $recordTitleAttribute = 'date';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label('Tanggal')->required()->disabledOn('edit'),
            Select::make('menu_id')->label('Menu')->relationship('menu', 'name')->searchable()->preload()->required()->disabledOn('edit')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('date', $get('date'))),
            TextInput::make('quota')->label('Kuota porsi')->integer()->minValue(0)->helperText('Kosongkan jika tanpa batas.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, j M Y')->sortable(),
                TextColumn::make('menu.name')->label('Menu')->searchable(),
                TextColumn::make('reserved')->label('Terpesan'),
                TextColumn::make('quota')->label('Kuota')->placeholder('Tanpa batas'),
            ])
            ->filters([
                Filter::make('date')->schema([DatePicker::make('value')->label('Tanggal')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $v) => $q->whereDate('date', $v))),
                Filter::make('upcoming')->label('Mulai hari ini')->default()->query(fn (Builder $query) => $query->whereDate('date', '>=', today())),
            ])
            ->recordActions([
                EditAction::make(),
                SafeDelete::make()->hidden(fn (MenuSchedule $record) => $record->reserved > 0),
            ])
            ->toolbarActions([

            ])->defaultSort('date');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMenuSchedules::route('/')];
    }
}
