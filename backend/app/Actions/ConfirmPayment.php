<?php

namespace App\Actions;

use App\Enums\DayStatus;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OperationalCalendar;
use Illuminate\Support\Facades\DB;

/** Idempoten: webhook yang sama boleh datang berkali-kali. */
class ConfirmPayment
{
    public function __construct(private OperationalCalendar $calendar) {}

    public function handle(Payment $payment, ?string $method = null, ?array $payload = null): void
    {
        DB::transaction(function () use ($payment, $method, $payload) {
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->paid_at) {
                return;
            }

            $payment->update(['status' => 'paid', 'method' => $method, 'payload' => $payload, 'paid_at' => now()]);

            // Uang masuk setelah pesanan batal: jangan dihidupkan lagi, kuotanya sudah dilepas.
            if ($order->status !== OrderStatus::Pending) {
                $order->update(['refund_status' => 'perlu', 'refund_note' => 'Pembayaran diterima setelah pesanan dibatalkan atau dibayar.']);

                return;
            }

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

            foreach ($order->deliveries as $delivery) {
                $delivery->transitionTo(DeliveryStatus::Paid, null, 'Pembayaran diterima');
            }

            if ($subscription = $order->subscription) {
                $subscription->update(['status' => SubscriptionStatus::Active]);

                foreach ($this->calendar->operationalDates($subscription->start_date, $subscription->days_total) as $date) {
                    $subscription->days()->create(['date' => $date->toDateString(), 'status' => DayStatus::Scheduled]);
                }
            }
        }, 3);
    }
}
