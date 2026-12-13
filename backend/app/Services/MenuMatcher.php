<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Personalisasi berbasis aturan, dipakai katalog dan langganan. */
class MenuMatcher
{
    /** Porsi satu kali makan dari target kalori harian. */
    private const MEAL_SHARE = 1 / 3;

    /** @return Collection<int, string> nama alergen pelanggan yang ada di menu */
    public function conflicts(Menu $menu, User $user): Collection
    {
        return $menu->allergens->whereIn('id', $user->allergens->pluck('id'))->pluck('name')->values();
    }

    /** Skor 0-100, atau null jika pelanggan belum mengisi preferensi. */
    public function score(Menu $menu, User $user): ?int
    {
        $pref = $user->preference;
        $parts = [];

        if ($pref?->diet_type_id) {
            $parts[] = [50, $menu->dietTypes->contains('id', $pref->diet_type_id) ? 1 : 0];
        }

        if ($pref?->calorie_target && $menu->calories) {
            $ideal = $pref->calorie_target * self::MEAL_SHARE;
            $parts[] = [30, max(0, 1 - abs($menu->calories - $ideal) / $ideal)];
        }

        if ($pref?->disliked) {
            $parts[] = [20, $this->containsDisliked($menu, $pref->disliked) ? 0 : 1];
        }

        if ($parts === []) {
            return null;
        }

        $weight = array_sum(array_column($parts, 0));

        return (int) round(100 * array_sum(array_map(fn ($p) => $p[0] * $p[1], $parts)) / $weight);
    }

    /** Menu aman terbaik untuk langganan, diurutkan. @param Collection<int, Menu> $menus */
    public function rankSafe(Collection $menus, User $user): Collection
    {
        return $menus
            ->filter(fn (Menu $m) => $this->conflicts($m, $user)->isEmpty())
            ->sortByDesc(fn (Menu $m) => $this->score($m, $user) ?? 0)
            ->values();
    }

    private function containsDisliked(Menu $menu, array $disliked): bool
    {
        $text = Str::lower(implode(' ', [$menu->name, ...($menu->ingredients ?? [])]));

        return collect($disliked)->contains(fn ($d) => trim($d) !== '' && Str::contains($text, Str::lower(trim($d))));
    }
}
