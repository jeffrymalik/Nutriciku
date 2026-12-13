<?php

namespace App\Actions;

use App\Enums\DayStatus;
use App\Enums\DeliveryStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\Subscription;
use App\Models\SubscriptionDay;
use App\Services\MenuMatcher;
use App\Services\OperationalCalendar;
use App\Services\QuotaService;
use Illuminate\Support\Facades\DB;

/** Membuat pengiriman harian langganan setelah cut-off. Aman dijalankan ulang. */
class GenerateSubscriptionDeliveries
{
    public function __construct(
        private OperationalCalendar $calendar,
        private MenuMatcher $matcher,
        private QuotaService $quota,
        private ManageSubscriptionDay $manage,
    ) {}

    /** @return int jumlah pengiriman yang dibuat */
    public function handle(): int
    {
        $created = 0;

        // Tanggal terjauh yang cut-off-nya bisa sudah lewat adalah besok.
        $days = SubscriptionDay::where('status', DayStatus::Scheduled)
            ->whereDate('date', '<=', today()->addDay())
            ->orderBy('date')->orderBy('id')->get();

        foreach ($days as $day) {
            if (now()->gte($this->calendar->cutoffFor($day->date)) && $this->generate($day)) {
                $created++;
            }
        }

        return $created;
    }

    /** Admin memilihkan menu untuk hari yang ditandai. */
    public function resolve(SubscriptionDay $day, int $menuId): void
    {
        DB::transaction(function () use ($day, $menuId) {
            $subscription = Subscription::lockForUpdate()->findOrFail($day->subscription_id);
            $day = SubscriptionDay::lockForUpdate()->findOrFail($day->id);

            if ($day->status !== DayStatus::Attention) {
                throw new BusinessRuleException('Hari ini sudah ditangani.');
            }

            $this->quota->reserve($menuId, $day->date, 1);
            $day->menu_id = $menuId;
            $this->createDelivery($subscription, $day);
        }, 3);
    }

    /** Admin menggeser hari yang ditandai ke akhir paket. */
    public function postpone(SubscriptionDay $day): void
    {
        DB::transaction(function () use ($day) {
            $subscription = Subscription::lockForUpdate()->findOrFail($day->subscription_id);
            $day = SubscriptionDay::lockForUpdate()->findOrFail($day->id);

            if ($day->status !== DayStatus::Attention) {
                throw new BusinessRuleException('Hari ini sudah ditangani.');
            }

            $this->manage->shift($subscription, $day);
        }, 3);
    }

    private function generate(SubscriptionDay $day): bool
    {
        return DB::transaction(function () use ($day) {
            $subscription = Subscription::with('user.preference', 'user.allergens')->lockForUpdate()->findOrFail($day->subscription_id);
            $day = SubscriptionDay::lockForUpdate()->findOrFail($day->id);

            if ($day->status !== DayStatus::Scheduled) {
                return false;
            }

            // Admin menutup tanggal ini setelah langganan dibeli.
            if (! $this->calendar->isOperational($day->date)) {
                $this->manage->shift($subscription, $day);

                return false;
            }

            if (! $day->menu_id && ! $this->autoSelect($subscription, $day)) {
                $day->update(['status' => DayStatus::Attention]);

                return false;
            }

            $this->createDelivery($subscription, $day);

            return true;
        }, 3);
    }

    private function autoSelect(Subscription $subscription, SubscriptionDay $day): bool
    {
        $date = $day->date->toDateString();
        $ids = MenuSchedule::where('date', $date)
            ->where(fn ($q) => $q->whereNull('quota')->orWhereColumn('reserved', '<', 'quota'))
            ->pluck('menu_id');
        $menus = Menu::with('allergens', 'dietTypes')->where('is_active', true)->findMany($ids);

        // Hindari menu kiriman sebelumnya bila ada pilihan aman lain.
        $previous = $subscription->days()->where('date', '<', $date)->whereNotNull('menu_id')->latest('date')->value('menu_id');
        $ranked = $this->matcher->rankSafe($menus, $subscription->user);
        $ranked = $ranked->where('id', '!=', $previous)->concat($ranked->where('id', $previous));

        foreach ($ranked as $menu) {
            try {
                $this->quota->reserve($menu->id, $day->date, 1);
            } catch (BusinessRuleException) {
                continue;
            }

            $day->fill(['menu_id' => $menu->id, 'auto_selected' => true]);

            return true;
        }

        return false;
    }

    private function createDelivery(Subscription $subscription, SubscriptionDay $day): void
    {
        $menu = Menu::findOrFail($day->menu_id);

        $delivery = $subscription->deliveries()->create([
            'code' => $subscription->code.'-'.$day->date->format('ymd'),
            'order_id' => $subscription->order_id,
            'user_id' => $subscription->user_id,
            'date' => $day->date->toDateString(),
            'slot' => $subscription->slot,
            'status' => DeliveryStatus::Paid,
            ...$subscription->only(['zone_id', 'zone_name', 'recipient', 'phone', 'address', 'address_notes', 'shipping_fee']),
        ]);
        $delivery->items()->create([
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'price' => (int) round($subscription->price / $subscription->days_total),
            'qty' => 1,
        ]);
        $delivery->transitionTo(DeliveryStatus::Paid, null, $day->auto_selected ? 'Menu dipilihkan otomatis' : 'Dibuat dari langganan');

        $day->fill(['status' => DayStatus::Generated, 'delivery_id' => $delivery->id])->save();
    }
}
