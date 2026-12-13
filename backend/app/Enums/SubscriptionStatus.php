<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubscriptionStatus: string implements HasColor, HasLabel
{
    case Pending = 'menunggu_bayar';
    case Active = 'aktif';
    case Done = 'selesai';
    case Cancelled = 'dibatalkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Bayar',
            self::Active => 'Aktif',
            self::Done => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Done => 'gray',
            self::Cancelled => 'danger',
        };
    }
}
