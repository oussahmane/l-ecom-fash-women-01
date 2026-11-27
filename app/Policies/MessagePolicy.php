<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.manage');
    }

    public function view(User $user, Message $message): bool
    {
        return $user->can('messages.manage');
    }

    public function update(User $user, Message $message): bool
    {
        return $user->can('messages.manage');
    }
}
