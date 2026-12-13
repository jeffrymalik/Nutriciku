<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\DietType;
use App\Models\Menu;
use App\Models\Plan;
use App\Models\TermsVersion;
use App\Models\Zone;
use App\Services\MenuMatcher;
use App\Services\OperationalCalendar;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private MenuMatcher $matcher, private OperationalCalendar $calendar) {}

    public function config(Settings $settings): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'diet_types' => DietType::orderBy('name')->get(['id', 'name', 'slug']),
            'allergens' => Allergen::orderBy('name')->get(['id', 'name', 'slug']),
            'zones' => Zone::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'fee']),
            'open_dates' => $this->calendar->openDates(),
            'slots' => $settings->get('slots'),
            'cutoff_time' => $settings->get('cutoff_time'),
            'operational_days' => $settings->get('operational_days'),
        ];
    }

    public function terms(): JsonResponse
    {
        return response()->json(TermsVersion::current()?->only('id', 'version', 'terms_body', 'privacy_body', 'published_at'));
    }

    public function plans(): JsonResponse
    {
        return response()->json(Plan::where('is_active', true)->orderBy('days')->get(['id', 'name', 'description', 'days', 'price']));
    }

    public function index(Request $request): array
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string'],
            'diet' => ['nullable', 'string'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0'],
            'calories_max' => ['nullable', 'integer', 'min:0'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', 'in:cocok,harga_asc,harga_desc,rating'],
            'show_allergens' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user('sanctum')?->load('preference', 'allergens');

        $menus = $this->baseQuery()
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where('name', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->whereRelation('category', 'slug', $v))
            ->when($f['diet'] ?? null, fn ($q, $v) => $q->whereRelation('dietTypes', 'slug', $v))
            ->when($f['price_min'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($f['price_max'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($f['calories_max'] ?? null, fn ($q, $v) => $q->where('calories', '<=', $v))
            ->when($f['date'] ?? null, fn ($q, $v) => $q
                ->whereHas('schedules', fn ($s) => $s->where('date', $v))
                ->with(['schedules' => fn ($s) => $s->where('date', $v)]))
            ->orderBy('name')
            ->get();

        // Skor dihitung di PHP. Cukup untuk katalog satu dapur (puluhan sampai ratusan menu).
        $rows = $menus->map(fn (Menu $m) => $this->present($m, $user, isset($f['date']) ? $m->schedules->first()?->remaining() : null));
        $hidden = 0;

        if ($user && ! ($f['show_allergens'] ?? false)) {
            $total = $rows->count();
            $rows = $rows->filter(fn ($r) => $r['allergen_conflicts']->isEmpty());
            $hidden = $total - $rows->count();
        }

        $rows = match ($f['sort'] ?? ($user ? 'cocok' : null)) {
            'cocok' => $rows->sortByDesc(fn ($r) => $r['match_score'] ?? -1),
            'harga_asc' => $rows->sortBy('price'),
            'harga_desc' => $rows->sortByDesc('price'),
            'rating' => $rows->sortByDesc(fn ($r) => $r['rating'] ?? 0),
            default => $rows,
        };
        $page = (int) ($f['page'] ?? 1);

        return [
            'data' => $rows->values()->forPage($page, self::PER_PAGE)->values(),
            'total' => $rows->count(),
            'page' => $page,
            'last_page' => max(1, (int) ceil($rows->count() / self::PER_PAGE)),
            'hidden_by_allergens' => $hidden,
        ];
    }

    public function show(Request $request, Menu $menu): array
    {
        abort_unless($menu->is_active, 404);
        $user = $request->user('sanctum')?->load('preference', 'allergens');
        $menu = $this->baseQuery()->findOrFail($menu->id);

        return [
            ...$this->present($menu, $user),
            'available' => $menu->schedules()->whereIn('date', $this->calendar->openDates())->orderBy('date')->get()
                ->map(fn ($s) => ['date' => $s->date->toDateString(), 'remaining' => $s->remaining()]),
            'reviews' => $menu->reviews()->with('user')->where('is_hidden', false)->latest()->limit(20)->get()
                ->map(fn ($r) => [
                    // Nama depan saja, demi privasi pelanggan.
                    'name' => strtok($r->user->name, ' '),
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'date' => $r->created_at->toDateString(),
                ]),
        ];
    }

    private function baseQuery(): Builder
    {
        $visible = fn ($q) => $q->where('is_hidden', false);

        return Menu::with('category', 'dietTypes', 'allergens')
            ->where('is_active', true)
            ->withAvg(['reviews' => $visible], 'rating')
            ->withCount(['reviews' => $visible]);
    }

    private function present(Menu $menu, $user, ?int $remaining = null): array
    {
        return [
            ...$menu->only('id', 'name', 'slug', 'description', 'price'),
            'image' => $menu->image ? Storage::disk('public')->url($menu->image) : null,
            'category' => $menu->category->name,
            'diet_types' => $menu->dietTypes->pluck('name'),
            'allergens' => $menu->allergens->pluck('name'),
            'ingredients' => $menu->ingredients ?? [],
            'nutrition' => $menu->calories === null ? null : $menu->only('calories', 'protein', 'carbs', 'fat'),
            'rating' => $menu->reviews_avg_rating ? round((float) $menu->reviews_avg_rating, 1) : null,
            'reviews_count' => $menu->reviews_count,
            'remaining' => $remaining,
            'match_score' => $user ? $this->matcher->score($menu, $user) : null,
            'allergen_conflicts' => $user ? $this->matcher->conflicts($menu, $user) : collect(),
        ];
    }
}
