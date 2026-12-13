<?php

namespace App\Policies;

use App\Models\SubscriptionDay;
use App\Models\User;

class SubscriptionDayPolicy
{
    use AdminBypass;

    public function update(User $user, SubscriptionDay $day): bool
    {
        return $day->subscription->user_id === $user->id;
    }
}
