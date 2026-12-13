<?php

namespace App\Support;

use Illuminate\Support\Str;

class Code
{
    public static function make(string $prefix): string
    {
        return $prefix.'-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
    }
}
