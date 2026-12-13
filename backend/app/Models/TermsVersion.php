<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TermsVersion extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        return static::where('published_at', '<=', now())->orderByDesc('published_at')->orderByDesc('id')->first();
    }
}
