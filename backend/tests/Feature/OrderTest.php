<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\TermsVersion;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(self::MONDAY);
    }

    public function test_server_computes_total_with_zone_fee_per_delivery(): void
    {
        $user = $this->user();
        $menu = $this->menu(['price' => 30000]);
        $this->schedule($menu);
        $this->schedule($menu, '2027-01-06');
        $cart = $this->cart($this->address($user, 12000), $menu, 2);
        $cart['deliveries'][] = ['date' => '2027-01-06', 'slot' => 'sore', 'items' => [['menu_id' => $menu->id, 'qty' => 1, 'price' => 1]]];

        $this->actingAs($user)->postJson('/api/v1/orders', $cart)->assertCreated()
            ->assertJsonPath('subtotal', 90000)->assertJsonPath('shipping_total', 24000)->assertJsonPath('total', 114000)
            ->assertJsonCount(2, 'deliveries');
    }

    public function test_cutoff_is_eight_pm_the_day_before(): void
    {
        $user = $this->user();
        $menu = $this->menu();
        $this->schedule($menu);
        $cart = $this->cart($this->address($user), $menu);

        $this->travelTo('2027-01-04 19:40:00');
        $expires = $this->actingAs($user)->postJson('/api/v1/orders', $cart)->assertCreated()->json('expires_at');
        $this->assertStringStartsWith('2027-01-04T20:00:00', $expires);

        $this->travelTo('2027-01-04 20:00:00');
        $this->postJson('/api/v1/orders', $cart)->assertUnprocessable();
    }

    public function test_weekend_closed_date_and_unscheduled_menu_are_rejected(): void
    {
        $user = $this->user();
        $menu = $this->menu();
        $address = $this->address($user);
        $this->schedule($menu, '2027-01-09');
        $this->schedule($menu, '2027-01-07');
        app(Settings::class)->put(['closed_dates' => ['2027-01-07']]);

        foreach (['2027-01-09', '2027-01-07', '2027-01-06'] as $date) {
            $this->actingAs($user)->postJson('/api/v1/orders', $this->cart($address, $menu, 1, $date))->assertUnprocessable();
        }
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_inactive_zone_cannot_check_out(): void
    {
        $user = $this->user();
        $menu = $this->menu();
        $this->schedule($menu);
        $address = $this->address($user);
        $address->zone->update(['is_active' => false]);

        $this->actingAs($user)->postJson('/api/v1/orders', $this->cart($address, $menu))->assertUnprocessable();
    }

    public function test_quota_is_held_then_released_on_expiry(): void
    {
        $menu = $this->menu();
        $schedule = $this->schedule($menu, self::TUESDAY, 3);
        $order = $this->order($this->user(), $menu, 2);
        $this->assertSame(2, $schedule->fresh()->reserved);

        $other = $this->user();
        $this->actingAs($other)->postJson('/api/v1/orders', $this->cart($this->address($other), $menu, 2))->assertUnprocessable();

        $this->travel(61)->minutes();
        $this->artisan('orders:expire');
        $this->artisan('orders:expire');

        $this->assertSame(0, $schedule->fresh()->reserved);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(DeliveryStatus::Cancelled, $order->deliveries()->first()->status);
    }

    public function test_ordering_requires_verified_email_and_latest_terms(): void
    {
        $user = $this->user();
        $menu = $this->menu();
        $this->schedule($menu);
        $cart = $this->cart($this->address($user), $menu);
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user)->postJson('/api/v1/orders', $cart)->assertForbidden()->assertJsonPath('code', 'email_unverified');

        $user->forceFill(['email_verified_at' => now()])->save();
        $terms = TermsVersion::create(['version' => '2', 'terms_body' => 'a', 'privacy_body' => 'b', 'published_at' => now()]);
        $this->postJson('/api/v1/orders', $cart)->assertForbidden()->assertJsonPath('code', 'terms_required');

        $this->postJson('/api/v1/terms/accept', ['terms_version_id' => $terms->id])->assertOk();
        $this->postJson('/api/v1/orders', $cart)->assertCreated();
    }

    public function test_customers_cannot_touch_each_others_data(): void
    {
        $owner = $this->user();
        $menu = $this->menu();
        $this->schedule($menu);
        $order = $this->order($owner, $menu);
        $address = $owner->addresses()->first();
        $this->actingAs($this->user());

        $this->getJson("/api/v1/orders/{$order->code}")->assertForbidden();
        $this->postJson("/api/v1/orders/{$order->code}/simulate")->assertForbidden();
        $this->deleteJson("/api/v1/addresses/{$address->id}")->assertForbidden();
        $this->postJson('/api/v1/orders', $this->cart($address, $menu))->assertNotFound();
    }

    public function test_admin_cancel_before_cutoff_releases_quota_and_flags_refund(): void
    {
        $menu = $this->menu();
        $schedule = $this->schedule($menu, self::TUESDAY, 5);
        $order = $this->order($this->user(), $menu, 2, paid: true);
        $admin = $this->user(Role::Admin);

        app(CancelOrder::class)->delivery($order->deliveries()->first(), $admin, 'Permintaan pelanggan');

        $this->assertSame(0, $schedule->fresh()->reserved);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('perlu', $order->fresh()->refund_status);

        $late = $this->order($this->user(), $menu, 1, paid: true);
        $this->travelTo('2027-01-04 20:30:00');
        $this->expectException(BusinessRuleException::class);
        app(CancelOrder::class)->byAdmin($late, $admin, 'Terlambat');
    }
}
