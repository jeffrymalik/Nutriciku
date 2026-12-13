<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah kurir/admin')->using(function (array $data): User {
                $user = new User($data);
                $user->forceFill(['role' => $data['role'], 'email_verified_at' => now()])->save();

                return $user;
            }),
        ];
    }
}
