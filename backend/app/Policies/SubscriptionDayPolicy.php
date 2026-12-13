<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SubscriptionDay;
use App\Models\User;

class SubscriptionDayPolicy
{
    public function update(User $user, SubscriptionDay $day): bool
    {
        return $user->role === Role::Admin || $day->subscription->user_id === $user->id;
    }
}
