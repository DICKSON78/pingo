<?php

namespace App\Actions;

use App\Models\VoiceOtp;

/**
 * Records how a voice OTP call went, from a status check or a webhook, and refunds the
 * charge when the provider did not charge for the call.
 */
final class ApplyVoiceOtpResult
{
    public function __construct(private readonly SendVoiceOtp $sendVoiceOtp) {}

    /**
     * @param  array<string, mixed>  $result  The provider's call status or webhook body.
     */
    public function handle(VoiceOtp $voiceOtp, array $result): void
    {
        $finished = (bool) ($result['finished'] ?? false) || ($result['status'] ?? null) === 'finished';

        $voiceOtp->update([
            'status' => $finished ? 'FINISHED' : (string) ($result['status'] ?? $voiceOtp->status),
            'result' => $result['result'] ?? $voiceOtp->result,
        ]);

        if ($finished && ($result['free'] ?? false) === true) {
            $this->sendVoiceOtp->refund($voiceOtp->loadMissing('user'), 'that was not charged ('.strtolower((string) ($result['result'] ?? 'not answered')).')');
        }
    }
}
