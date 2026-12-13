<?php

namespace App\Models;

use App\Enums\DayStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class SubscriptionDay extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => DayStatus::class,
            'date' => 'date:Y-m-d',
            'auto_selected' => 'boolean',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
