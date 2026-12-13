<?php

namespace App\Filament\Resources\DietTypes;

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

class DietTypeResource extends Resource
{
    protected static ?string $model = \App\Models\DietType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Tipe Diet';

    protected static ?string $pluralModelLabel = 'Tipe Diet';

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
        return ['index' => Pages\ManageDietTypes::route('/')];
    }
}
