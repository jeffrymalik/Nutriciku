<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'ingredients' => 'array',
            'is_active' => 'boolean',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function dietTypes(): BelongsToMany
    {
        return $this->belongsToMany(DietType::class);
    }

    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MenuSchedule::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    protected static function booted(): void
    {
        static::saving(fn (self $m) => $m->slug = $m->slug ?: Str::slug($m->name));
    }
}
