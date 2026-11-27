<?php

namespace App\Activity;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(?User $user, string $logName, string $description, ?Model $subject = null, array $properties = []): void
    {
        if (! $user instanceof User) {
            return;
        }

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'log_name' => $logName,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'created_at' => now(),
        ]);
    }
}
