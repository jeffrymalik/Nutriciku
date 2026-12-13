<?php

namespace App\Actions;

use App\Enums\DayStatus;
use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdvanceDelivery
{
    private const FROM = [
        'diproses' => [DeliveryStatus::Paid],
        'dikirim' => [DeliveryStatus::Paid, DeliveryStatus::Processing],
        'selesai' => [DeliveryStatus::Shipping],
    ];

    public function handle(Delivery $delivery, DeliveryStatus $to, User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($delivery, $to, $by, $note) {
            $delivery = Delivery::lockForUpdate()->findOrFail($delivery->id);

            if (! in_array($delivery->status, self::FROM[$to->value] ?? [], true)) {
                throw new BusinessRuleException("Status {$delivery->status->getLabel()} tidak bisa diubah menjadi {$to->getLabel()}.");
            }

            if ($to === DeliveryStatus::Shipping) {
                if (! $delivery->courier_id) {
                    throw new BusinessRuleException('Tugaskan kurir terlebih dahulu.');
                }
                if ($delivery->date->isFuture()) {
                    throw new BusinessRuleException('Pengiriman ini belum dijadwalkan untuk hari ini.');
                }
            }

            if (filled($note)) {
                $delivery->courier_note = $note;
            }

            $delivery->transitionTo($to, $by, $note);

            if ($to === DeliveryStatus::Done && $delivery->subscription_id) {
                $this->closeSubscription($delivery->subscription_id);
            }
        });
    }

    public function assign(Delivery $delivery, User $courier): void
    {
        if ($courier->role !== Role::Courier || ! $courier->is_active) {
            throw new BusinessRuleException('Pilih kurir yang aktif.');
        }

        DB::transaction(function () use ($delivery, $courier) {
            $delivery = Delivery::lockForUpdate()->findOrFail($delivery->id);

            if (! in_array($delivery->status, [DeliveryStatus::Paid, DeliveryStatus::Processing], true)) {
                throw new BusinessRuleException('Pengiriman ini sudah tidak bisa ditugaskan.');
            }

            $delivery->update(['courier_id' => $courier->id]);
        });
    }

    private function closeSubscription(int $id): void
    {
        $subscription = Subscription::lockForUpdate()->findOrFail($id);
        $open = $subscription->days()->whereIn('status', [DayStatus::Scheduled, DayStatus::Attention])->exists()
            || $subscription->deliveries()->whereNotIn('status', [DeliveryStatus::Done, DeliveryStatus::Cancelled])->exists();

        if (! $open && $subscription->status === SubscriptionStatus::Active) {
            $subscription->update(['status' => SubscriptionStatus::Done]);
        }
    }
}
