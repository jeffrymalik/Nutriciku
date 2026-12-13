<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'disliked' => 'array',
        ];
    }

    public function dietType(): BelongsTo
    {
        return $this->belongsTo(DietType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
