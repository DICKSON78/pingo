<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * A zero-cost gateway used for local development and tests.
 *
 * It records every message in the application log instead of contacting a
 * real SMS provider, and can simulate failures through configuration.
 */
final class LogSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly float $failureRate = 0.0,
    ) {}

    public function send(string $phoneNumber, string $body, ?string $senderName = null): SmsDeliveryResult
    {
        if ($this->failureRate > 0 && mt_rand() / mt_getrandmax() < $this->failureRate) {
            return SmsDeliveryResult::failure('Simulated gateway failure.');
        }

        $gatewayMessageId = (string) Str::uuid();

        $this->logger->info('[Pingo SMS] Message delivered', [
            'gateway_message_id' => $gatewayMessageId,
            'to' => $phoneNumber,
            'sender_name' => $senderName,
            'body' => $body,
        ]);

        return SmsDeliveryResult::success($gatewayMessageId);
    }

    public function sendWhatsapp(string $phoneNumber, string $templateId, array $templateParams = []): SmsDeliveryResult
    {
        $this->logger->info('[Pingo WhatsApp] Template delivered', [
            'to' => $phoneNumber,
            'template_id' => $templateId,
            'params' => $templateParams,
        ]);

        return SmsDeliveryResult::success((string) Str::uuid());
    }
}
