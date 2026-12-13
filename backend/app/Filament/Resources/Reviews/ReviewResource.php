<?php

namespace App\Filament\Resources\Reviews;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = \App\Models\Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'Review';

    protected static ?string $pluralModelLabel = 'Review';

    protected static ?string $recordTitleAttribute = 'id';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('menu.name')->label('Menu')->searchable(),
                TextColumn::make('user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('rating')->label('Bintang')->sortable(),
                TextColumn::make('comment')->label('Komentar')->wrap()->placeholder('Tanpa komentar'),
                ToggleColumn::make('is_hidden')->label('Sembunyikan'),
            ])
            ->filters([

            ])
            ->recordActions([

            ])
            ->toolbarActions([

            ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReviews::route('/')];
    }
}
