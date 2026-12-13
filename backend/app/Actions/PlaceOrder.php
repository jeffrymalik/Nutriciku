<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Services\QuotaService;
use App\Support\Code;
use Illuminate\Support\Facades\DB;

class PlaceOrder
{
    public function __construct(private QuoteCheckout $quote, private QuotaService $quota) {}

    public function handle(User $user, Address $address, array $deliveries): Order
    {
        return DB::transaction(function () use ($user, $address, $deliveries) {
            $quote = $this->quote->handle($address, $deliveries);

            $order = $user->orders()->create([
                'code' => Code::make('NTR'),
                'type' => 'satuan',
                'status' => OrderStatus::Pending,
                'subtotal' => $quote['subtotal'],
                'shipping_total' => $quote['shipping_total'],
                'total' => $quote['total'],
                'expires_at' => $quote['expires_at'],
            ]);

            foreach ($quote['deliveries'] as $i => $line) {
                foreach ($line['items'] as $item) {
                    $this->quota->reserve($item['menu_id'], $line['date'], $item['qty']);
                }

                $delivery = $order->deliveries()->create([
                    'code' => $order->code.'-'.($i + 1),
                    'user_id' => $user->id,
                    'date' => $line['date'],
                    'slot' => $line['slot'],
                    'status' => DeliveryStatus::Pending,
                    ...$address->snapshot(),
                ]);
                $delivery->items()->createMany($line['items']);
                $delivery->transitionTo(DeliveryStatus::Pending, $user);
            }

            return $order;
        }, 3);
    }
}
