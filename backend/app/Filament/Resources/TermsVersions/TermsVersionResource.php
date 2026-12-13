<?php

namespace App\Filament\Resources\TermsVersions;

use App\Filament\Support\SafeDelete;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TermsVersionResource extends Resource
{
    protected static ?string $model = \App\Models\TermsVersion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'S&K dan Privasi';

    protected static ?string $pluralModelLabel = 'S&K dan Privasi';

    protected static ?string $recordTitleAttribute = 'version';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('version')->label('Versi')->required()->maxLength(20)->unique(ignoreRecord: true),
            DateTimePicker::make('published_at')->label('Waktu terbit')->seconds(false)->helperText('Kosongkan untuk draf. Setelah terbit, pelanggan harus menyetujui ulang dan versi ini tidak bisa diubah.'),
            Textarea::make('terms_body')->label('Syarat & Ketentuan')->required()->rows(12)->columnSpanFull(),
            Textarea::make('privacy_body')->label('Kebijakan Privasi')->required()->rows(12)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->label('Versi'),
                TextColumn::make('published_at')->label('Terbit')->dateTime('j M Y H:i')->placeholder('Draf')->sortable(),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make()->hidden(fn ($record) => $record->published_at?->isPast()),
                SafeDelete::make()->hidden(fn ($record) => $record->published_at?->isPast()),
            ])
            ->toolbarActions([

            ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTermsVersions::route('/')];
    }
}
