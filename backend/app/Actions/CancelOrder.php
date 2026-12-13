<?php

namespace App\Actions;

use App\Enums\DayStatus;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\OperationalCalendar;
use App\Services\QuotaService;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function __construct(private QuotaService $quota, private OperationalCalendar $calendar) {}

    /** Pesanan belum dibayar: kedaluwarsa atau dibatalkan. */
    public function expire(Order $order, string $reason = 'Batas waktu pembayaran habis'): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Pending) {
                $this->cancelAll($order, $reason, null);
            }
        }, 3);
    }

    /** Admin membatalkan seluruh pesanan, hanya sebelum cut-off. */
    public function byAdmin(Order $order, User $admin, string $reason): void
    {
        DB::transaction(function () use ($order, $admin, $reason) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Cancelled) {
                throw new BusinessRuleException('Pesanan sudah dibatalkan.');
            }

            $wasPaid = $order->status === OrderStatus::Paid;

            if ($wasPaid && $order->type === 'satuan') {
                $active = $order->deliveries->where('status', '!=', DeliveryStatus::Cancelled);

                if ($active->contains(fn (Delivery $d) => now()->gte($this->calendar->cutoffFor($d->date)))) {
                    throw new BusinessRuleException('Ada pengiriman yang sudah lewat cut-off. Batalkan per pengiriman.');
                }
            }

            $this->cancelAll($order, $reason, $admin);

            if ($wasPaid) {
                $order->update(['refund_status' => 'perlu', 'refund_note' => $reason]);
            }
        }, 3);
    }

    /** Admin membatalkan satu jadwal pengiriman dari pesanan yang sudah dibayar. */
    public function delivery(Delivery $delivery, User $admin, string $reason): void
    {
        DB::transaction(function () use ($delivery, $admin, $reason) {
            $order = Order::lockForUpdate()->findOrFail($delivery->order_id);
            $delivery = Delivery::with('items')->lockForUpdate()->findOrFail($delivery->id);

            if (! in_array($delivery->status, [DeliveryStatus::Paid, DeliveryStatus::Processing], true)) {
                throw new BusinessRuleException('Pengiriman ini tidak bisa dibatalkan.');
            }

            if (now()->gte($this->calendar->cutoffFor($delivery->date))) {
                throw new BusinessRuleException('Batas pembatalan (cut-off) sudah lewat.');
            }

            $this->cancelDelivery($delivery, $reason, $admin);
            $order->update([
                'refund_status' => 'perlu',
                'refund_note' => str(trim("{$order->refund_note} {$delivery->code}: {$reason}"))->limit(250, ''),
            ]);

            if ($order->deliveries()->where('status', '!=', DeliveryStatus::Cancelled)->doesntExist()) {
                $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            }
        }, 3);
    }

    private function cancelAll(Order $order, string $reason, ?User $by): void
    {
        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason]);

        if ($subscription = $order->subscription) {
            $days = $subscription->days()
                ->whereIn('status', [DayStatus::Scheduled, DayStatus::Attention])
                ->orderBy('date')->lockForUpdate()->get();

            foreach ($days as $day) {
                // Menu yang sudah lewat cut-off tidak dilepas kuotanya, dapur sudah berjalan.
                if ($day->menu_id && now()->lt($this->calendar->cutoffFor($day->date))) {
                    $this->quota->release($day->menu_id, $day->date, 1);
                }
                $day->update(['status' => DayStatus::Cancelled]);
            }
            $subscription->update(['status' => SubscriptionStatus::Cancelled]);

            return;
        }

        foreach ($order->deliveries()->with('items')->orderBy('date')->get() as $delivery) {
            if ($delivery->status !== DeliveryStatus::Cancelled) {
                $this->cancelDelivery($delivery, $reason, $by);
            }
        }
    }

    private function cancelDelivery(Delivery $delivery, string $reason, ?User $by): void
    {
        foreach ($delivery->items->sortBy('menu_id') as $item) {
            $this->quota->release($item->menu_id, $delivery->date, $item->qty);
        }

        $delivery->transitionTo(DeliveryStatus::Cancelled, $by, $reason);
    }
}
