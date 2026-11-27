<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function view(User $user, User $subject): bool
    {
        return $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $subject): bool
    {
        return $user->can('users.manage');
    }

    public function delete(User $user, User $subject): bool
    {
        if (! $user->can('users.manage') || $user->is($subject)) {
            return false;
        }

        return ! $this->isLastOwner($subject);
    }

    public function isLastOwner(User $subject): bool
    {
        return $subject->hasRole(StaffRole::Owner->value)
            && User::role(StaffRole::Owner->value)->count() <= 1;
    }
}
