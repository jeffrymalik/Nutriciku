<?php

namespace App\Filament\Resources\Deliveries;

use App\Actions\AdvanceDelivery;
use App\Actions\CancelOrder;
use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Filament\Support\Guard;
use App\Models\Delivery;
use App\Models\User;
use App\Models\Zone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class DeliveryResource extends Resource
{
    protected static ?string $model = \App\Models\Delivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Pengiriman';

    protected static ?string $pluralModelLabel = 'Pengiriman';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationBadge(): ?string
    {
        return (string) (Delivery::whereNull('courier_id')->whereIn('status', [DeliveryStatus::Paid, DeliveryStatus::Processing])->whereDate('date', '<=', today()->addDay())->count()) ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['items', 'courier', 'user'])->where('status', '!=', DeliveryStatus::Pending);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('code')->label('Kode'),
            TextEntry::make('status')->badge(),
            TextEntry::make('recipient')->label('Penerima'),
            TextEntry::make('phone')->label('HP'),
            TextEntry::make('address')->label('Alamat')->columnSpanFull(),
            TextEntry::make('address_notes')->label('Catatan alamat')->placeholder('-'),
            TextEntry::make('courier_note')->label('Catatan kurir')->placeholder('-'),
            RepeatableEntry::make('logs')->label('Riwayat status')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Waktu')->dateTime('j M Y H:i'),
                TextEntry::make('user.name')->label('Oleh')->placeholder('Sistem'),
                TextEntry::make('note')->label('Catatan')->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, j M')->sortable(),
                TextColumn::make('slot')->label('Slot')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('recipient')->label('Penerima')->searchable()->description(fn (Delivery $record) => $record->phone),
                TextColumn::make('zone_name')->label('Zona')->sortable(),
                TextColumn::make('menu')->label('Menu')->state(fn (Delivery $record) => $record->items->map(fn ($i) => "{$i->qty}x {$i->menu_name}")->all())->listWithLineBreaks(),
                TextColumn::make('courier.name')->label('Kurir')->placeholder('Belum ditugaskan')->badge()->color(fn ($state) => $state ? 'info' : 'danger'),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                Filter::make('date')->schema([DatePicker::make('value')->label('Tanggal kirim')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $v) => $q->whereDate('date', $v)))
                    ->indicateUsing(fn (array $data) => ($data['value'] ?? null) ? 'Tanggal '.$data['value'] : null),
                SelectFilter::make('slot')->options(fn () => collect(app(\App\Services\Settings::class)->get('slots'))->pluck('label', 'key')),
                SelectFilter::make('zone_name')->label('Zona')->options(fn () => Zone::pluck('name', 'name')),
                SelectFilter::make('status')->options(DeliveryStatus::class),
                TernaryFilter::make('courier_id')->label('Kurir')->nullable()->trueLabel('Sudah ditugaskan')->falseLabel('Belum ditugaskan'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('assign')->label('Tugaskan')->icon('heroicon-o-user-plus')
                    ->visible(fn (Delivery $record) => in_array($record->status, [DeliveryStatus::Paid, DeliveryStatus::Processing], true))
                    ->schema([self::courierSelect()])
                    ->action(fn (Delivery $record, array $data, AdvanceDelivery $advance) => Guard::run(fn () => $advance->assign($record, User::findOrFail($data['courier_id'])), 'Kurir ditugaskan')),
                Action::make('cancel')->label('Batalkan')->icon('heroicon-o-x-circle')->color('danger')->requiresConfirmation()
                    ->modalDescription('Hanya bisa sebelum cut-off. Pesanan akan ditandai perlu refund.')
                    ->visible(fn (Delivery $record) => in_array($record->status, [DeliveryStatus::Paid, DeliveryStatus::Processing], true))
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(200)])
                    ->action(fn (Delivery $record, array $data, CancelOrder $cancel) => Guard::run(fn () => $cancel->delivery($record, auth()->user(), $data['reason']), 'Pengiriman dibatalkan')),
            ])
            ->toolbarActions([
                BulkAction::make('assign')->label('Tugaskan kurir')->icon('heroicon-o-user-plus')
                    ->schema([self::courierSelect()])
                    ->action(function (Collection $records, array $data, AdvanceDelivery $advance) {
                        $courier = User::findOrFail($data['courier_id']);
                        Guard::each($records, fn ($d) => $advance->assign($d, $courier), 'pengiriman ditugaskan');
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('process')->label('Tandai diproses')->icon('heroicon-o-fire')->color('warning')->requiresConfirmation()
                    ->action(fn (Collection $records, AdvanceDelivery $advance) => Guard::each($records, fn ($d) => $advance->handle($d, DeliveryStatus::Processing, auth()->user()), 'pengiriman diproses'))
                    ->deselectRecordsAfterCompletion(),
            ])->defaultSort('date', 'desc');
    }

    private static function courierSelect(): Select
    {
        return Select::make('courier_id')->label('Kurir')->required()
            ->options(fn () => User::where('role', Role::Courier)->where('is_active', true)->orderBy('name')->pluck('name', 'id'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDeliveries::route('/')];
    }
}
