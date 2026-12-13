<?php

namespace App\Http\Resources;

use App\Services\OperationalCalendar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $reviewed = $this->whenLoaded('reviews', fn () => $this->reviews->pluck('rating', 'menu_id'), collect());

        return [
            ...$this->only('code', 'slot', 'recipient', 'phone', 'address', 'address_notes', 'zone_name', 'shipping_fee', 'courier_note'),
            'date' => $this->date->toDateString(),
            'slot_label' => app(OperationalCalendar::class)->slotLabel($this->slot),
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'courier' => $this->whenLoaded('courier', fn () => $this->courier?->name),
            'items' => $this->items->map(fn ($i) => [
                ...$i->only('menu_id', 'menu_name', 'price', 'qty'),
                'my_rating' => $reviewed[$i->menu_id] ?? null,
            ]),
            'logs' => $this->whenLoaded('logs', fn () => $this->logs->sortBy('id')->values()->map(fn ($l) => [
                'status_label' => $l->status->getLabel(),
                'note' => $l->note,
                'at' => $l->created_at->toIso8601String(),
            ])),
        ];
    }
}
