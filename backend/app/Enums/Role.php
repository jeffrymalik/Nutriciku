<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Courier = 'kurir';
    case Customer = 'pelanggan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Courier => 'Kurir',
            self::Customer => 'Pelanggan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Courier => 'info',
            self::Customer => 'success',
        };
    }
}
