<?php

namespace App\Filament\Resources\SubscriptionDays\Pages;

use App\Filament\Resources\SubscriptionDays\SubscriptionDayResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSubscriptionDays extends ManageRecords
{
    protected static string $resource = SubscriptionDayResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
