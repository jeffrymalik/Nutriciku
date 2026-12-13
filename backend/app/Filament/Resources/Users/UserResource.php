<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = \App\Models\User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pengguna';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->disabledOn('edit'),
            TextInput::make('phone')->label('Nomor HP')->tel()->required()->maxLength(20),
            Select::make('role')->label('Peran')->options([Role::Courier->value => 'Kurir', Role::Admin->value => 'Admin'])->required()->visibleOn('create'),
            TextInput::make('password')->label('Kata sandi')->password()->revealable()->minLength(8)->required()->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->label('HP'),
                TextColumn::make('role')->label('Peran')->badge(),
                TextColumn::make('orders_count')->label('Pesanan')->counts('orders'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('created_at')->label('Bergabung')->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Peran')->options(Role::class),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle')->label(fn (User $record) => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')->color('gray')->requiresConfirmation()
                    ->hidden(fn (User $record) => $record->is(auth()->user()))
                    ->action(function (User $record) {
                        $record->forceFill(['is_active' => ! $record->is_active])->save();
                        if (! $record->is_active) {
                            $record->tokens()->delete();
                        }
                    }),
            ])
            ->toolbarActions([

            ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
