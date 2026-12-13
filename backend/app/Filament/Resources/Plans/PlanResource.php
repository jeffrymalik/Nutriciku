<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Support\SafeDelete;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class PlanResource extends Resource
{
    protected static ?string $model = \App\Models\Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Paket Langganan';

    protected static ?string $pluralModelLabel = 'Paket Langganan';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('days')->label('Jumlah hari kerja')->integer()->minValue(1)->maxValue(60)->required(),
            TextInput::make('price')->label('Harga paket')->prefix('Rp')->integer()->minValue(0)->required()->helperText('Belum termasuk ongkir (tarif zona x hari).'),
            Toggle::make('is_active')->label('Dijual')->default(true),
            Textarea::make('description')->label('Deskripsi')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama'),
                TextColumn::make('days')->label('Hari kerja'),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0),
                ToggleColumn::make('is_active')->label('Dijual'),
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
        return ['index' => Pages\ManagePlans::route('/')];
    }
}
