<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MidtransGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /** Simulator hanya untuk lokal dan pengujian, dan hanya jika kunci belum diisi. */
    public function isSimulated(): bool
    {
        return ! $this->isConfigured() && app()->environment('local', 'testing');
    }

    /** @return array{token: string, redirect_url: string} */
    public function createTransaction(Order $order, string $reference): array
    {
        $response = $this->http()->post($this->snapUrl(), [
            'transaction_details' => ['order_id' => $reference, 'gross_amount' => $order->total],
            'customer_details' => [
                'first_name' => $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->user->phone,
            ],
            'expiry' => [
                'unit' => 'minute',
                'duration' => max(1, (int) floor(now()->diffInMinutes($order->expires_at))),
            ],
            'callbacks' => ['finish' => config('app.frontend_url').'/pesanan/'.$order->code],
        ]);

        if ($response->failed()) {
            report(new \RuntimeException('Midtrans Snap gagal: HTTP '.$response->status()));
            throw new BusinessRuleException('Pembayaran belum bisa dibuka. Coba lagi sebentar.');
        }

        return $response->json();
    }

    public function status(string $reference): ?array
    {
        $response = $this->http()->get($this->apiUrl()."/v2/{$reference}/status");
        $data = $response->json();

        return $response->successful() && isset($data['transaction_status']) ? $data : null;
    }

    public function hasValidSignature(array $payload): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').config('services.midtrans.server_key'));

        return hash_equals($expected, (string) ($payload['signature_key'] ?? ''));
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth(config('services.midtrans.server_key'), '')->acceptJson()->timeout(15);
    }

    private function snapUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiUrl(): string
    {
        return config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
}
