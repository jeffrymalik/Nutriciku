<?php

namespace Tests\Feature;

use App\Actions\AdvanceDelivery;
use App\Actions\GenerateSubscriptionDeliveries;
use App\Enums\DayStatus;
use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\Allergen;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(self::MONDAY);
    }

    private function dates($subscription): array
    {
        return $subscription->days()->orderBy('date')->get()->map(fn ($d) => $d->date->toDateString())->all();
    }

    public function test_days_skip_the_weekend_and_shipping_is_fee_times_days(): void
    {
        $sub = $this->subscribe($this->user());

        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertSame(['2027-01-05', '2027-01-06', '2027-01-07', '2027-01-08', '2027-01-11'], $this->dates($sub));
        $this->assertSame(50000, $sub->order->shipping_total);
        $this->assertSame(225000, $sub->order->total);
    }

    public function test_skip_moves_the_day_to_the_end_and_frees_quota(): void
    {
        $menu = $this->menu();
        $schedule = $this->schedule($menu, self::TUESDAY, 1);
        $sub = $this->subscribe($this->user());
        $day = $sub->days()->orderBy('date')->first();

        $this->putJson("/api/v1/subscription-days/{$day->id}", ['menu_id' => $menu->id])->assertOk();
        $this->assertSame(1, $schedule->fresh()->reserved);

        $this->postJson("/api/v1/subscription-days/{$day->id}/skip")->assertOk()->assertJsonPath('days_left', 5);
        $this->assertSame(0, $schedule->fresh()->reserved);
        $this->assertSame('2027-01-12', last($this->dates($sub)));

        $this->travelTo('2027-01-05 20:00:00');
        $next = $sub->days()->whereDate('date', '2027-01-06')->first();
        $this->postJson("/api/v1/subscription-days/{$next->id}/skip")->assertUnprocessable();
    }

    public function test_nightly_job_is_idempotent_and_uses_the_chosen_menu(): void
    {
        $chosen = $this->menu();
        $this->schedule($chosen);
        $this->schedule($this->menu());
        $sub = $this->subscribe($this->user());
        $day = $sub->days()->orderBy('date')->first();
        $this->putJson("/api/v1/subscription-days/{$day->id}", ['menu_id' => $chosen->id])->assertOk();

        $this->artisan('subscriptions:generate');
        $this->assertSame(0, $sub->deliveries()->count());

        $this->travelTo('2027-01-04 20:00:00');
        $this->artisan('subscriptions:generate');
        $this->artisan('subscriptions:generate');

        $this->assertSame(1, $sub->deliveries()->count());
        $this->assertSame($chosen->id, $sub->deliveries()->first()->items()->first()->menu_id);
    }

    public function test_auto_selection_never_picks_an_allergen(): void
    {
        $user = $this->user();
        $nut = Allergen::create(['name' => 'Kacang']);
        $user->allergens()->attach($nut);
        $unsafe = $this->menu();
        $unsafe->allergens()->attach($nut);
        $this->schedule($unsafe);
        $this->schedule($unsafe, '2027-01-06');
        $safe = $this->menu();
        $this->schedule($safe, '2027-01-06');
        $sub = $this->subscribe($user);

        $this->travelTo('2027-01-04 20:00:00');
        $this->artisan('subscriptions:generate');
        $flagged = $sub->days()->orderBy('date')->first();
        $this->assertSame(DayStatus::Attention, $flagged->status);

        $this->travelTo('2027-01-05 20:00:00');
        $this->artisan('subscriptions:generate');
        $this->assertSame($safe->id, $sub->deliveries()->sole()->items()->first()->menu_id);

        app(GenerateSubscriptionDeliveries::class)->postpone($flagged);
        $this->assertSame('2027-01-12', last($this->dates($sub)));
    }

    public function test_date_closed_after_purchase_is_shifted(): void
    {
        $this->schedule($this->menu());
        $sub = $this->subscribe($this->user());
        app(Settings::class)->put(['closed_dates' => [self::TUESDAY]]);

        $this->travelTo('2027-01-04 20:00:00');
        $this->artisan('subscriptions:generate');

        $this->assertSame(0, $sub->deliveries()->count());
        $this->assertSame('2027-01-12', last($this->dates($sub)));
    }

    public function test_subscription_closes_after_the_last_delivery(): void
    {
        $this->schedule($this->menu());
        $sub = $this->subscribe($this->user(), 1);
        $courier = $this->user(Role::Courier);
        $advance = app(AdvanceDelivery::class);

        $this->travelTo('2027-01-04 20:00:00');
        $this->artisan('subscriptions:generate');
        $delivery = $sub->deliveries()->first();
        $advance->assign($delivery, $courier);

        $this->travelTo('2027-01-05 10:00:00');
        $advance->handle($delivery, DeliveryStatus::Shipping, $courier);
        $advance->handle($delivery, DeliveryStatus::Done, $courier);

        $this->assertSame(SubscriptionStatus::Done, $sub->fresh()->status);
    }
}
