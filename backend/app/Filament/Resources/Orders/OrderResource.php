<?php

namespace App\Filament\Resources\Orders;

use App\Actions\CancelOrder;
use App\Enums\OrderStatus;
use App\Filament\Support\Guard;
use App\Models\Delivery;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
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

class OrderResource extends Resource
{
    protected static ?string $model = \App\Models\Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationBadge(): ?string
    {
        return (string) (Order::where('refund_status', 'perlu')->count()) ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'deliveries.items', 'payments']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('code')->label('Kode'),
            TextEntry::make('status')->badge(),
            TextEntry::make('user.name')->label('Pelanggan'),
            TextEntry::make('user.phone')->label('HP'),
            TextEntry::make('subtotal')->money('IDR', locale: 'id', decimalPlaces: 0),
            TextEntry::make('shipping_total')->label('Ongkir')->money('IDR', locale: 'id', decimalPlaces: 0),
            TextEntry::make('total')->money('IDR', locale: 'id', decimalPlaces: 0),
            TextEntry::make('paid_at')->label('Dibayar')->dateTime('j M Y H:i')->placeholder('Belum'),
            TextEntry::make('cancel_reason')->label('Alasan batal')->placeholder('-'),
            TextEntry::make('refund_note')->label('Catatan refund')->placeholder('-'),
            RepeatableEntry::make('deliveries')->label('Pengiriman')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('date')->label('Tanggal')->date('D, j M Y'),
                TextEntry::make('slot'),
                TextEntry::make('status')->badge(),
                TextEntry::make('items')->label('Menu')->state(fn (Delivery $record) => $record->items->map(fn ($i) => "{$i->qty}x {$i->menu_name}")->join(', ')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Dibuat')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('type')->label('Jenis')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('total')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('refund_status')->label('Refund')->badge()->color(fn ($state) => $state === 'perlu' ? 'danger' : 'success')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')->options(OrderStatus::class),
                SelectFilter::make('type')->label('Jenis')->options(['satuan' => 'Satuan', 'langganan' => 'Langganan']),
                SelectFilter::make('refund_status')->label('Refund')->options(['perlu' => 'Perlu refund', 'selesai' => 'Selesai']),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('cancel')->label('Batalkan')->color('danger')->icon('heroicon-o-x-circle')->requiresConfirmation()
                    ->visible(fn (Order $record) => $record->status !== OrderStatus::Cancelled)
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(200)])
                    ->action(fn (Order $record, array $data, CancelOrder $cancel) => Guard::run(fn () => $cancel->byAdmin($record, auth()->user(), $data['reason']), 'Pesanan dibatalkan')),
                Action::make('refunded')->label('Refund selesai')->color('success')->icon('heroicon-o-banknotes')
                    ->visible(fn (Order $record) => $record->refund_status === 'perlu')
                    ->schema([TextInput::make('note')->label('Catatan (nominal, rekening, tanggal)')->required()->maxLength(250)])
                    ->action(fn (Order $record, array $data) => $record->update(['refund_status' => 'selesai', 'refund_note' => $data['note']])),
            ])
            ->toolbarActions([

            ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageOrders::route('/')];
    }
}
