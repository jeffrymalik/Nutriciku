<?php

namespace App\Filament\Resources\Zones;

use App\Filament\Support\SafeDelete;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ZoneResource extends Resource
{
    protected static ?string $model = \App\Models\Zone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Zona & Ongkir';

    protected static ?string $pluralModelLabel = 'Zona & Ongkir';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Kecamatan')->required()->maxLength(100),
            TextInput::make('city')->label('Kota')->maxLength(100),
            TextInput::make('fee')->label('Ongkir')->prefix('Rp')->integer()->minValue(0)->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Kecamatan')->searchable()->sortable(),
                TextColumn::make('city')->label('Kota'),
                TextColumn::make('fee')->label('Ongkir')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make(),
                SafeDelete::make(),
            ])
            ->toolbarActions([

            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageZones::route('/')];
    }
}
