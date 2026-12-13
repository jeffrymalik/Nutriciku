<?php

namespace App\Filament\Resources\Menus;

use App\Filament\Support\SafeDelete;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    protected static ?string $model = \App\Models\Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Menu';

    protected static ?string $pluralModelLabel = 'Menu';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi menu')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(150),
                Select::make('category_id')->label('Kategori')->relationship('category', 'name')->required(),
                TextInput::make('price')->label('Harga')->prefix('Rp')->integer()->minValue(0)->required(),
                Toggle::make('is_active')->label('Dijual')->default(true)->inline(false),
                Textarea::make('description')->label('Deskripsi')->required()->rows(3)->columnSpanFull(),
                FileUpload::make('image')->label('Foto')->image()->disk('public')->directory('menus')->visibility('public')->maxSize(2048)->columnSpanFull(),
            ]),
            Section::make('Diet dan alergen')->columns(2)->columnSpanFull()->schema([
                Select::make('dietTypes')->label('Tipe diet')->relationship('dietTypes', 'name')->multiple()->preload(),
                Select::make('allergens')->label('Alergen')->relationship('allergens', 'name')->multiple()->preload()
                    ->helperText('Penting untuk keamanan pelanggan. Pastikan lengkap.'),
                TagsInput::make('ingredients')->label('Bahan utama')->columnSpanFull(),
            ]),
            Section::make('Nutrisi per porsi')->description('Opsional. Isi hanya jika datanya bisa dipertanggungjawabkan.')->columns(4)->columnSpanFull()->schema([
                TextInput::make('calories')->label('Kalori (kkal)')->integer()->minValue(0)->maxValue(5000),
                TextInput::make('protein')->label('Protein (g)')->numeric()->minValue(0)->maxValue(999),
                TextInput::make('carbs')->label('Karbohidrat (g)')->numeric()->minValue(0)->maxValue(999),
                TextInput::make('fat')->label('Lemak (g)')->numeric()->minValue(0)->maxValue(999),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable(),
                TextColumn::make('calories')->label('Kalori')->suffix(' kkal')->placeholder('Belum diisi')->sortable(),
                TextColumn::make('allergens.name')->label('Alergen')->badge()->color('danger'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategori')->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
                SafeDelete::make(),
            ])
            ->toolbarActions([

            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMenus::route('/')];
    }
}
