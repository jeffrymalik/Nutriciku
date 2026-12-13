<?php

namespace App\Actions;

use App\Models\Payment;

/** Menerapkan status Midtrans dari webhook terverifikasi atau API status. */
class HandleMidtransStatus
{
    public function __construct(private ConfirmPayment $confirm, private CancelOrder $cancel) {}

    public function handle(array $payload): void
    {
        $payment = Payment::with('order')->where('provider', 'midtrans')->where('reference', $payload['order_id'] ?? '')->first();

        if (! $payment) {
            return;
        }

        $status = $payload['transaction_status'] ?? '';
        $paid = $status === 'settlement' || ($status === 'capture' && ($payload['fraud_status'] ?? 'accept') === 'accept');

        if ($paid) {
            if ((int) round((float) ($payload['gross_amount'] ?? 0)) !== $payment->amount) {
                report(new \RuntimeException("Nominal Midtrans tidak cocok untuk {$payment->reference}"));

                return;
            }

            $this->confirm->handle($payment, $payload['payment_type'] ?? null, $payload);

            return;
        }

        if ($payment->paid_at) {
            return;
        }

        // "deny" tidak membatalkan pesanan: pelanggan masih bisa mencoba metode lain.
        if (in_array($status, ['expire', 'cancel'], true)) {
            $payment->update(['status' => $status, 'payload' => $payload]);
            $this->cancel->expire($payment->order, 'Pembayaran kedaluwarsa atau dibatalkan');
        }
    }
}
