<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(fn (self $m) => $m->slug = $m->slug ?: Str::slug($m->name));
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }
}
