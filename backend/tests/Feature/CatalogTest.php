<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\DietType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_allergens_are_hidden_until_toggled(): void
    {
        $user = $this->user();
        $nut = Allergen::create(['name' => 'Kacang']);
        $user->allergens()->attach($nut);
        $this->menu(['name' => 'Gado'])->allergens()->attach($nut);
        $this->menu(['name' => 'Sup']);

        $this->getJson('/api/v1/menus')->assertJsonPath('total', 2);
        $this->actingAs($user)->getJson('/api/v1/menus')->assertJsonPath('total', 1)->assertJsonPath('hidden_by_allergens', 1);
        $this->getJson('/api/v1/menus?show_allergens=1&q=Gado')->assertJsonPath('data.0.allergen_conflicts', ['Kacang']);
    }

    public function test_best_match_comes_first(): void
    {
        $user = $this->user();
        $keto = DietType::create(['name' => 'Keto']);
        $user->preference()->create(['diet_type_id' => $keto->id, 'calorie_target' => 1500, 'disliked' => ['brokoli']]);
        $this->menu(['name' => 'A', 'calories' => 900, 'ingredients' => ['Brokoli']]);
        $this->menu(['name' => 'B', 'calories' => 500, 'ingredients' => ['ayam']])->dietTypes()->attach($keto);

        $this->actingAs($user)->getJson('/api/v1/menus')
            ->assertJsonPath('data.0.name', 'B')->assertJsonPath('data.0.match_score', 100)
            ->assertJsonPath('data.1.match_score', 6);
    }

    public function test_filters_by_schedule_price_and_hides_missing_nutrition(): void
    {
        $this->schedule($this->menu(['name' => 'Murah', 'price' => 20000]), self::TUESDAY, 10);
        $this->schedule($this->menu(['name' => 'Mahal', 'price' => 90000]));
        $this->menu(['name' => 'Tidak terjadwal', 'price' => 20000]);

        $this->getJson('/api/v1/menus?price_max=50000&date='.self::TUESDAY)
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.name', 'Murah')
            ->assertJsonPath('data.0.remaining', 10)->assertJsonPath('data.0.nutrition', null);
    }
}
