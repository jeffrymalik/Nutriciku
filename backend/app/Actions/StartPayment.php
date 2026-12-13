<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransGateway;

class StartPayment
{
    public function __construct(private MidtransGateway $gateway) {}

    public function handle(Order $order): Payment
    {
        if ($order->status !== OrderStatus::Pending || $order->expires_at->isPast()) {
            throw new BusinessRuleException('Pesanan ini sudah tidak bisa dibayar.');
        }

        if ($existing = $order->payments()->where('status', 'pending')->latest('id')->first()) {
            return $existing;
        }

        $reference = $order->code.'-P'.($order->payments()->count() + 1);

        if ($this->gateway->isSimulated()) {
            return $order->payments()->create(['provider' => 'simulator', 'reference' => $reference, 'amount' => $order->total]);
        }

        if (! $this->gateway->isConfigured()) {
            throw new BusinessRuleException('Pembayaran belum diaktifkan. Hubungi Nutriciku.');
        }

        $snap = $this->gateway->createTransaction($order, $reference);

        return $order->payments()->create([
            'provider' => 'midtrans',
            'reference' => $reference,
            'amount' => $order->total,
            'snap_token' => $snap['token'],
            'redirect_url' => $snap['redirect_url'],
        ]);
    }
}
