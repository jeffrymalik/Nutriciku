<?php

namespace App\Filament\Resources\Allergens;

use App\Filament\Support\SafeDelete;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AllergenResource extends Resource
{
    protected static ?string $model = \App\Models\Allergen::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Alergen';

    protected static ?string $pluralModelLabel = 'Alergen';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(60)->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('menus_count')->label('Jumlah menu')->counts('menus'),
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
        return ['index' => Pages\ManageAllergens::route('/')];
    }
}
