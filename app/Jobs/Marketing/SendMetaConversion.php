<?php

namespace App\Jobs\Marketing;

use App\Models\MarketingEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendMetaConversion implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $marketingEventId) {}

    public function handle(): void
    {
        $event = MarketingEvent::query()->find($this->marketingEventId);

        if ($event === null || $event->status !== 'pending') {
            return;
        }

        $consent = (bool) $event->order?->attribution?->marketing_consent;

        $event->forceFill([
            'status' => 'skipped',
            'skip_reason' => $consent ? 'capi_disabled' : 'consent_denied',
            'attempts' => $event->attempts + 1,
        ])->save();
    }
}
