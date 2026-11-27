<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wilaya;

class WilayaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('delivery.manage');
    }

    public function view(User $user, Wilaya $wilaya): bool
    {
        return $user->can('delivery.manage');
    }

    public function update(User $user, Wilaya $wilaya): bool
    {
        return $user->can('delivery.manage');
    }
}
