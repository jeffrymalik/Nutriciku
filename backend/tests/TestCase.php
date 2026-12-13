<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Address;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Senin, 4 Januari 2027 pukul 09.00. */
    protected const MONDAY = '2027-01-04 09:00:00';

    protected const TUESDAY = '2027-01-05';

    protected function user(Role $role = Role::Customer): User
    {
        $user = User::factory()->make(['phone' => '081234567890']);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    protected function address(User $user, int $fee = 10000): Address
    {
        $zone = Zone::create(['name' => 'Tebet', 'fee' => $fee]);

        return $user->addresses()->create([
            'zone_id' => $zone->id, 'label' => 'Kos', 'recipient' => 'Sari', 'phone' => '081234567890', 'detail' => 'Jl. Contoh 1',
        ])->load('zone');
    }

    protected function menu(array $attributes = []): Menu
    {
        $category = Category::firstOrCreate(['slug' => 'bowl'], ['name' => 'Bowl']);

        return Menu::create(['name' => 'Menu '.uniqid(), 'description' => 'x', 'price' => 30000, 'category_id' => $category->id, ...$attributes]);
    }

    protected function schedule(Menu $menu, string $date = self::TUESDAY, ?int $quota = null): MenuSchedule
    {
        return MenuSchedule::create(['menu_id' => $menu->id, 'date' => $date, 'quota' => $quota]);
    }

    protected function cart(Address $address, Menu $menu, int $qty = 1, string $date = self::TUESDAY): array
    {
        return ['address_id' => $address->id, 'deliveries' => [['date' => $date, 'slot' => 'siang', 'items' => [['menu_id' => $menu->id, 'qty' => $qty]]]]];
    }

    protected function order(User $user, Menu $menu, int $qty = 1, bool $paid = false): Order
    {
        $code = $this->actingAs($user)->postJson('/api/v1/orders', $this->cart($this->address($user), $menu, $qty))->assertCreated()->json('code');

        if ($paid) {
            $this->postJson("/api/v1/orders/{$code}/simulate")->assertOk();
        }

        return Order::firstWhere('code', $code);
    }

    protected function subscribe(User $user, int $days = 5): Subscription
    {
        $plan = Plan::create(['name' => "Paket {$days}", 'days' => $days, 'price' => 35000 * $days]);
        $json = $this->actingAs($user)->postJson('/api/v1/subscriptions', [
            'plan_id' => $plan->id, 'address_id' => $this->address($user)->id, 'start_date' => self::TUESDAY, 'slot' => 'siang',
        ])->assertCreated()->json();
        $this->postJson("/api/v1/orders/{$json['order_code']}/simulate")->assertOk();

        return Subscription::firstWhere('code', $json['code']);
    }
}
