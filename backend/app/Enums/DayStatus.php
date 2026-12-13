<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DayStatus: string implements HasColor, HasLabel
{
    case Scheduled = 'terjadwal';
    case Skipped = 'dilewati';
    case Attention = 'perlu_perhatian';
    case Generated = 'dibuat';
    case Cancelled = 'dibatalkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Skipped => 'Dilewati',
            self::Attention => 'Perlu perhatian admin',
            self::Generated => 'Pengiriman dibuat',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Skipped => 'gray',
            self::Attention => 'danger',
            self::Generated => 'success',
            self::Cancelled => 'danger',
        };
    }
}
