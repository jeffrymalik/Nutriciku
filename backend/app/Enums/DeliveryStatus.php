<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DeliveryStatus: string implements HasColor, HasLabel
{
    case Pending = 'menunggu_pembayaran';
    case Paid = 'dibayar';
    case Processing = 'diproses';
    case Shipping = 'dikirim';
    case Done = 'selesai';
    case Cancelled = 'dibatalkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Paid => 'Dibayar',
            self::Processing => 'Diproses',
            self::Shipping => 'Dikirim',
            self::Done => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Paid => 'info',
            self::Processing => 'warning',
            self::Shipping => 'primary',
            self::Done => 'success',
            self::Cancelled => 'danger',
        };
    }
}
