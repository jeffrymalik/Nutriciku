<?php

namespace App\Filament\Resources\DietTypes\Pages;

use App\Filament\Resources\DietTypes\DietTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDietTypes extends ManageRecords
{
    protected static string $resource = DietTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
