<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/** Admin memiliki semua akses. Aturan bisnisnya tetap dijaga di Actions. */
trait AdminBypass
{
    public function before(User $user): ?bool
    {
        return $user->role === Role::Admin ? true : null;
    }
}
