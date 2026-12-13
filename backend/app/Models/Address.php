<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Salinan untuk pesanan dan langganan. */
    public function snapshot(): array
    {
        return [
            'zone_id' => $this->zone_id,
            'zone_name' => $this->zone->name,
            'recipient' => $this->recipient,
            'phone' => $this->phone,
            'address' => $this->detail,
            'address_notes' => $this->notes,
            'shipping_fee' => $this->zone->fee,
        ];
    }
}
