<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    private Order $midtransOrder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(self::MONDAY);
        config(['services.midtrans.server_key' => 'kunci-uji']);
        Http::preventStrayRequests();
        Http::fake(['*/snap/v1/transactions' => Http::response(['token' => 't', 'redirect_url' => 'https://example.test/pay'])]);

        $menu = $this->menu();
        $this->schedule($menu, self::TUESDAY, 5);
        $this->midtransOrder = $this->order($this->user(), $menu);
        $this->postJson("/api/v1/orders/{$this->midtransOrder->code}/pay")->assertOk()->assertJsonPath('simulated', false);
    }

    private function payload(string $status = 'settlement', ?string $amount = null): array
    {
        $p = [
            'order_id' => $this->midtransOrder->payments()->first()->reference,
            'status_code' => '200',
            'gross_amount' => $amount ?? $this->midtransOrder->total.'.00',
            'transaction_status' => $status,
            'payment_type' => 'qris',
        ];

        return [...$p, 'signature_key' => hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].'kunci-uji')];
    }

    public function test_webhook_marks_paid_once(): void
    {
        $this->postJson('/api/v1/webhooks/midtrans', $this->payload())->assertOk();
        $this->postJson('/api/v1/webhooks/midtrans', $this->payload())->assertOk();

        $order = $this->midtransOrder->fresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNull($order->refund_status);
        $this->assertSame(2, $order->deliveries()->first()->logs()->count());
    }

    public function test_bad_signature_and_wrong_amount_do_nothing(): void
    {
        $this->postJson('/api/v1/webhooks/midtrans', [...$this->payload(), 'signature_key' => 'x'])->assertForbidden();
        $this->postJson('/api/v1/webhooks/midtrans', $this->payload('settlement', '1.00'))->assertOk();

        $this->assertSame(OrderStatus::Pending, $this->midtransOrder->fresh()->status);
    }

    public function test_payment_after_expiry_flags_refund_instead_of_reviving(): void
    {
        $this->travel(61)->minutes();
        $this->artisan('orders:expire');
        $this->postJson('/api/v1/webhooks/midtrans', $this->payload())->assertOk();

        $order = $this->midtransOrder->fresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('perlu', $order->refund_status);
    }

    public function test_simulator_is_off_when_midtrans_is_configured(): void
    {
        $this->postJson("/api/v1/orders/{$this->midtransOrder->code}/simulate")->assertNotFound();
    }
}
