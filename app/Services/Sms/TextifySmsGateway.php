<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Illuminate\Support\Str;

final class TextifySmsGateway implements SmsGateway
{
    public function __construct(
        private readonly TextifyClient $client,
        private readonly string $senderName,
    ) {}

    public function send(string $phoneNumber, string $body, ?string $senderName = null): SmsDeliveryResult
    {
        try {
            $this->client->send([
                'sender_name' => $senderName ?: $this->senderName,
                'is_scheduled' => false,
                'messages' => [
                    ['receiver' => $phoneNumber, 'content' => $body],
                ],
            ]);

            return SmsDeliveryResult::success((string) Str::uuid());
        } catch (TextifyException $exception) {
            return SmsDeliveryResult::failure($exception->getMessage());
        }
    }

    public function sendWhatsapp(string $phoneNumber, string $templateId, array $templateParams = []): SmsDeliveryResult
    {
        try {
            $this->client->send([
                'channel' => 'whatsapp',
                'template_id' => $templateId,
                'whatsapp_source' => 'default',
                'messages' => [
                    ['receiver' => $phoneNumber, 'template_params' => $templateParams],
                ],
            ]);

            return SmsDeliveryResult::success((string) Str::uuid());
        } catch (TextifyException $exception) {
            return SmsDeliveryResult::failure($exception->getMessage());
        }
    }
}
