<?php

namespace App\Filament\Resources\Subscriptions;

use App\Enums\DayStatus;
use App\Enums\SubscriptionStatus;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SubscriptionResource extends Resource
{
    protected static ?string $model = \App\Models\Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Langganan';

    protected static ?string $pluralModelLabel = 'Langganan';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'days.menu']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('code')->label('Kode'),
            TextEntry::make('status')->badge(),
            TextEntry::make('recipient')->label('Penerima'),
            TextEntry::make('phone')->label('HP'),
            TextEntry::make('address')->label('Alamat')->columnSpanFull(),
            RepeatableEntry::make('days')->label('Hari kirim')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('date')->label('Tanggal')->date('D, j M Y'),
                TextEntry::make('menu.name')->label('Menu')->placeholder('Belum dipilih'),
                TextEntry::make('status')->badge(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('plan_name')->label('Paket'),
                TextColumn::make('start_date')->label('Mulai')->date('j M Y')->sortable(),
                TextColumn::make('left')->label('Sisa hari')->state(fn ($record) => $record->days->whereIn('status', [DayStatus::Scheduled, DayStatus::Attention])->count()),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->options(SubscriptionStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([

            ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSubscriptions::route('/')];
    }
}
