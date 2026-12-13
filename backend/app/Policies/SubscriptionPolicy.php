<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function view(User $user, Subscription $subscription): bool
    {
        return $user->role === Role::Admin || $subscription->user_id === $user->id;
    }
}
