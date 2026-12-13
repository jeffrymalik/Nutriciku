<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Delivery;
use App\Models\User;

class DeliveryPolicy
{
    use AdminBypass;

    public function view(User $user, Delivery $delivery): bool
    {
        return $delivery->user_id === $user->id;
    }

    public function deliver(User $user, Delivery $delivery): bool
    {
        return $user->role === Role::Courier && $delivery->courier_id === $user->id;
    }
}
