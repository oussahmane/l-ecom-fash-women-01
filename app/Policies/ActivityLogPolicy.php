<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dashboard.access');
    }

    public function view(User $user, ActivityLog $log): bool
    {
        return $user->can('dashboard.access');
    }
}
