<?php

namespace App\Actions;

use App\Enums\DayStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Subscription;
use App\Models\SubscriptionDay;
use App\Services\OperationalCalendar;
use App\Services\QuotaService;
use Illuminate\Support\Facades\DB;

class ManageSubscriptionDay
{
    public function __construct(private QuotaService $quota, private OperationalCalendar $calendar) {}

    public function chooseMenu(SubscriptionDay $day, int $menuId): void
    {
        DB::transaction(function () use ($day, $menuId) {
            [, $day] = $this->lockEditable($day);

            if ($day->menu_id === $menuId) {
                return;
            }

            $this->quota->reserve($menuId, $day->date, 1);

            if ($day->menu_id) {
                $this->quota->release($day->menu_id, $day->date, 1);
            }

            $day->update(['menu_id' => $menuId, 'auto_selected' => false]);
        }, 3);
    }

    public function skip(SubscriptionDay $day): SubscriptionDay
    {
        return DB::transaction(function () use ($day) {
            [$subscription, $day] = $this->lockEditable($day);

            return $this->shift($subscription, $day);
        }, 3);
    }

    /** Geser ke hari operasional setelah hari terakhir paket. Panggil di dalam transaksi. */
    public function shift(Subscription $subscription, SubscriptionDay $day): SubscriptionDay
    {
        if ($day->menu_id) {
            $this->quota->release($day->menu_id, $day->date, 1);
        }

        $day->update(['status' => DayStatus::Skipped, 'menu_id' => null]);

        return $subscription->days()->create([
            'date' => $this->calendar->nextOperational($subscription->days()->max('date'))->toDateString(),
            'status' => DayStatus::Scheduled,
        ]);
    }

    /** @return array{Subscription, SubscriptionDay} */
    private function lockEditable(SubscriptionDay $day): array
    {
        $subscription = Subscription::lockForUpdate()->findOrFail($day->subscription_id);
        $day = SubscriptionDay::lockForUpdate()->findOrFail($day->id);

        if ($subscription->status !== SubscriptionStatus::Active || $day->status !== DayStatus::Scheduled) {
            throw new BusinessRuleException('Hari ini sudah tidak bisa diubah.');
        }

        if (now()->gte($this->calendar->cutoffFor($day->date))) {
            throw new BusinessRuleException('Batas perubahan untuk hari ini sudah lewat.');
        }

        return [$subscription, $day];
    }
}
