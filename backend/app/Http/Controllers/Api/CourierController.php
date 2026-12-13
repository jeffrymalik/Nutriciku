<?php

namespace App\Http\Controllers\Api;

use App\Actions\AdvanceDelivery;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $deliveries = Delivery::with('items')
            ->where('courier_id', $request->user()->id)
            ->where('date', $data['date'] ?? today()->toDateString())
            ->whereNotIn('status', [DeliveryStatus::Pending, DeliveryStatus::Cancelled])
            ->orderBy('slot')->orderBy('zone_name')->orderBy('id')->get();

        return response()->json(DeliveryResource::collection($deliveries));
    }

    public function update(Request $request, Delivery $delivery, AdvanceDelivery $advance): DeliveryResource
    {
        $data = $request->validate([
            'status' => ['required', 'in:dikirim,selesai'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $advance->handle($delivery, DeliveryStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        return new DeliveryResource($delivery->refresh()->load('items'));
    }
}
