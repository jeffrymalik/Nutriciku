<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\OperationalCalendar;
use App\Support\Code;
use Illuminate\Support\Facades\DB;

class PurchaseSubscription
{
    public function __construct(private QuoteCheckout $quote, private OperationalCalendar $calendar) {}

    public function handle(User $user, Plan $plan, Address $address, string $startDate, string $slot): Subscription
    {
        if (! $plan->is_active) {
            throw new BusinessRuleException('Paket ini sudah tidak dijual.');
        }

        $this->quote->assertDeliverable($address);
        $this->calendar->assertOpen($startDate);

        if (! in_array($slot, $this->calendar->slotKeys(), true)) {
            throw new BusinessRuleException('Slot pengiriman tidak tersedia.');
        }

        return DB::transaction(function () use ($user, $plan, $address, $startDate, $slot) {
            $shipping = $address->zone->fee * $plan->days;

            $order = $user->orders()->create([
                'code' => Code::make('NTR'),
                'type' => 'langganan',
                'status' => OrderStatus::Pending,
                'subtotal' => $plan->price,
                'shipping_total' => $shipping,
                'total' => $plan->price + $shipping,
                'expires_at' => $this->calendar->paymentDeadline($startDate),
            ]);

            return $order->subscription()->create([
                'code' => Code::make('SUB'),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'days_total' => $plan->days,
                'price' => $plan->price,
                'start_date' => $startDate,
                'slot' => $slot,
                'status' => SubscriptionStatus::Pending,
                ...$address->snapshot(),
            ]);
        });
    }
}
