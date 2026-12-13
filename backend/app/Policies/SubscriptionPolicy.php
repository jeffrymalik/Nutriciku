<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    use AdminBypass;

    public function view(User $user, Subscription $subscription): bool
    {
        return $subscription->user_id === $user->id;
    }
}
