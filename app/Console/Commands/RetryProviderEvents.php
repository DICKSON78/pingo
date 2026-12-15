<?php

namespace App\Console\Commands;

use App\Jobs\ProcessProviderEvent;
use App\Models\TextifyWebhookEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('provider:retry-events')]
#[Description('Queue again provider webhook events (delivery reports, voice results) that could not be processed yet')]
class RetryProviderEvents extends Command
{
    /**
     * Events older than this are left alone; the provider would have matched them long before.
     */
    private const GIVE_UP_AFTER_HOURS = 72;

    public function handle(): int
    {
        $queued = 0;

        TextifyWebhookEvent::query()
            ->whereNull('processed_at')
            ->whereIn('entity', ['messages', 'voice-callouts', 'voice-otp'])
            ->where('created_at', '>=', now()->subHours(self::GIVE_UP_AFTER_HOURS))
            ->where('updated_at', '<=', now()->subMinutes(10))
            ->orderBy('id')
            ->limit(1000)
            ->pluck('id')
            ->each(function (int $eventId) use (&$queued): void {
                ProcessProviderEvent::dispatch($eventId);
                $queued++;
            });

        $this->info("Queued {$queued} waiting event(s).");

        return self::SUCCESS;
    }
}
