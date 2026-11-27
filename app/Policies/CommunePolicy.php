<?php

namespace App\Policies;

use App\Models\Commune;
use App\Models\User;

class CommunePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('delivery.manage');
    }

    public function view(User $user, Commune $commune): bool
    {
        return $user->can('delivery.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('delivery.manage');
    }

    public function update(User $user, Commune $commune): bool
    {
        return $user->can('delivery.manage');
    }

    public function delete(User $user, Commune $commune): bool
    {
        return $user->can('delivery.manage');
    }
}
