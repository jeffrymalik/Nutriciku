<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public const RELATIONS = ['deliveries.items', 'deliveries.logs', 'deliveries.reviews', 'deliveries.courier', 'subscription'];

    public function toArray(Request $request): array
    {
        return [
            ...$this->only('code', 'type', 'subtotal', 'shipping_total', 'total', 'cancel_reason', 'refund_status'),
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'subscription_code' => $this->subscription?->code,
            'plan_name' => $this->subscription?->plan_name,
            'deliveries' => DeliveryResource::collection($this->deliveries->sortBy('date')->values()),
        ];
    }
}
