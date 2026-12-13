<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\Review;

class SubmitReview
{
    public function handle(Delivery $delivery, int $menuId, int $rating, ?string $comment): Review
    {
        if ($delivery->status !== DeliveryStatus::Done) {
            throw new BusinessRuleException('Ulasan bisa diberikan setelah pesanan selesai.');
        }

        if ($delivery->items()->where('menu_id', $menuId)->doesntExist()) {
            throw new BusinessRuleException('Menu ini tidak ada di pengiriman tersebut.');
        }

        $review = Review::firstOrCreate(
            ['delivery_id' => $delivery->id, 'menu_id' => $menuId],
            ['user_id' => $delivery->user_id, 'rating' => $rating, 'comment' => $comment],
        );

        if (! $review->wasRecentlyCreated) {
            throw new BusinessRuleException('Menu ini sudah Anda ulas untuk pengiriman tersebut.');
        }

        return $review;
    }
}
