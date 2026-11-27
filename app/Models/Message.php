<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'phone',
    'email',
    'subject',
    'body',
    'preferred_contact',
    'status',
    'locale',
    'ip_address',
    'user_agent',
    'read_at',
    'archived_at',
])]
class Message extends Model
{
    public function markRead(): void
    {
        $this->forceFill([
            'status' => 'read',
            'read_at' => $this->read_at ?? now(),
            'archived_at' => null,
        ])->save();
    }

    public function markUnread(): void
    {
        $this->forceFill([
            'status' => 'unread',
            'read_at' => null,
            'archived_at' => null,
        ])->save();
    }

    public function archive(): void
    {
        $this->forceFill([
            'status' => 'archived',
            'read_at' => $this->read_at ?? now(),
            'archived_at' => $this->archived_at ?? now(),
        ])->save();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
