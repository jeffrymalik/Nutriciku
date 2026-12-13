<?php

namespace App\Http\Controllers\Api;

use App\Actions\ManageSubscriptionDay;
use App\Actions\PurchaseSubscription;
use App\Enums\DayStatus;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionDay;
use App\Services\OperationalCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private OperationalCalendar $calendar) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->subscriptions()->with('days.menu', 'days.delivery', 'order')->latest('id')->get()->map($this->present(...)));
    }

    public function show(Subscription $subscription): array
    {
        return $this->present($subscription->load('days.menu', 'days.delivery', 'order'));
    }

    public function store(Request $request, PurchaseSubscription $purchase): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'address_id' => ['required', 'integer'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'slot' => ['required', 'string'],
        ]);
        $subscription = $purchase->handle(
            $request->user(),
            Plan::findOrFail($data['plan_id']),
            $request->user()->addresses()->with('zone')->findOrFail($data['address_id']),
            $data['start_date'],
            $data['slot'],
        );

        return response()->json(['code' => $subscription->code, 'order_code' => $subscription->order->code], 201);
    }

    public function chooseMenu(Request $request, SubscriptionDay $day, ManageSubscriptionDay $manage): array
    {
        $data = $request->validate(['menu_id' => ['required', 'integer']]);
        $manage->chooseMenu($day, (int) $data['menu_id']);

        return $this->show($day->subscription);
    }

    public function skip(SubscriptionDay $day, ManageSubscriptionDay $manage): array
    {
        $manage->skip($day);

        return $this->show($day->subscription);
    }

    private function present(Subscription $s): array
    {
        $days = $s->days->sortBy('date')->values();

        return [
            ...$s->only('code', 'plan_name', 'days_total', 'price', 'recipient', 'address', 'zone_name', 'shipping_fee'),
            'order_code' => $s->order->code,
            'start_date' => $s->start_date->toDateString(),
            'slot_label' => $this->calendar->slotLabel($s->slot),
            'status' => $s->status->value,
            'status_label' => $s->status->getLabel(),
            'days_left' => $days->whereIn('status', [DayStatus::Scheduled, DayStatus::Attention])->count(),
            'days' => $days->map(fn (SubscriptionDay $d) => [
                'id' => $d->id,
                'date' => $d->date->toDateString(),
                'menu_id' => $d->menu_id,
                'menu_name' => $d->menu?->name,
                'auto_selected' => $d->auto_selected,
                'status' => $d->status->value,
                'status_label' => $d->delivery?->status->getLabel() ?? $d->status->getLabel(),
                'editable' => $d->status === DayStatus::Scheduled && now()->lt($this->calendar->cutoffFor($d->date)),
            ]),
        ];
    }
}
