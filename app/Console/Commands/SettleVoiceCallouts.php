<?php

namespace App\Console\Commands;

use App\Actions\SettleVoiceCallout;
use App\Exceptions\TextifyException;
use App\Models\VoiceCallout;
use App\Services\Textify\TextifyClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('voice:settle-callouts')]
#[Description('Check running voice call-outs and settle the credits of those that have finished')]
class SettleVoiceCallouts extends Command
{
    /**
     * The provider asks for no more than one status check per call-out every 30 seconds.
     */
    private const PER_RUN = 50;

    public function handle(TextifyClient $client, SettleVoiceCallout $settleVoiceCallout): int
    {
        $settled = 0;

        VoiceCallout::query()
            ->whereNull('settled_at')
            ->whereNotNull('callout_id')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->orderBy('updated_at')
            ->limit(self::PER_RUN)
            ->get()
            ->each(function (VoiceCallout $callout) use ($client, $settleVoiceCallout, &$settled): void {
                try {
                    $result = $client->voiceCallout((string) $callout->callout_id);
                    $callout->update(['status' => $result['status'] ?? $callout->status]);

                    if (in_array($callout->status, SettleVoiceCallout::FINAL_STATUSES, true)) {
                        $settleVoiceCallout->handle($callout);
                        $settled++;
                    }
                } catch (TextifyException $exception) {
                    $this->warn("Call-out #{$callout->id}: {$exception->getMessage()}");
                }
            });

        $this->info("Settled {$settled} call-out(s).");

        return self::SUCCESS;
    }
}
