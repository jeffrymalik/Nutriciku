<?php

namespace Tests\Feature;

use App\Actions\AdvanceDelivery;
use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_courier_delivers_only_assigned_orders_then_customer_reviews_once(): void
    {
        $this->travelTo(self::MONDAY);
        $customer = $this->user();
        $courier = $this->user(Role::Courier);
        $menu = $this->menu();
        $this->schedule($menu);
        $delivery = $this->order($customer, $menu, 1, paid: true)->deliveries()->first();
        $url = "/api/v1/courier/deliveries/{$delivery->code}";
        $review = "/api/v1/deliveries/{$delivery->code}/reviews";
        app(AdvanceDelivery::class)->assign($delivery, $courier);

        $this->actingAs($courier)->patchJson($url, ['status' => 'dikirim'])->assertUnprocessable();

        $this->travelTo('2027-01-05 10:00:00');
        $this->actingAs($this->user(Role::Courier))->patchJson($url, ['status' => 'dikirim'])->assertForbidden();
        $this->getJson('/api/v1/courier/deliveries')->assertJsonCount(0);

        $this->actingAs($courier)->getJson('/api/v1/courier/deliveries')->assertJsonCount(1);
        $this->patchJson($url, ['status' => 'selesai'])->assertUnprocessable();
        $this->patchJson($url, ['status' => 'dikirim'])->assertOk();

        $this->actingAs($customer)->postJson($review, ['menu_id' => $menu->id, 'rating' => 5])->assertUnprocessable();

        $this->actingAs($courier)->patchJson($url, ['status' => 'selesai', 'note' => 'Dititip ke satpam'])
            ->assertOk()->assertJsonPath('courier_note', 'Dititip ke satpam');

        $this->actingAs($customer)->postJson($review, ['menu_id' => $menu->id, 'rating' => 5, 'comment' => 'Enak'])->assertCreated();
        $this->postJson($review, ['menu_id' => $menu->id, 'rating' => 1])->assertUnprocessable();
        $this->getJson("/api/v1/menus/{$menu->slug}")->assertJsonPath('rating', 5)->assertJsonPath('reviews_count', 1);
    }
}
