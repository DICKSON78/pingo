<?php

namespace App\Actions;

use App\Models\Message;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Support\PhoneNumber;

final class CreateApiMessage
{
    public function __construct(private readonly CreateMessage $createMessage) {}

    /**
     * @param  array{channel: string, body?: string, sender_name?: string|null, recipients: array<int, string>, whatsapp_template_id?: int|null, template_params?: array<int, string>}  $data
     */
    public function handle(User $user, array $data): Message
    {
        $templateParams = $data['template_params'] ?? [];
        $recipients = array_map(
            fn (string $phone) => [
                'phone_number' => $phone,
                'contact_id' => null,
                'template_params' => $templateParams,
            ],
            array_values(array_unique(array_filter(array_map(
                fn (string $phone): ?string => PhoneNumber::normalizeAllowed($phone),
                $data['recipients'],
            )))),
        );

        $whatsappTemplateId = null;

        if ($data['channel'] === 'whatsapp') {
            $whatsappTemplateId = WhatsappTemplate::findOrFail($data['whatsapp_template_id'])->template_id;
        }

        return $this->createMessage->handle($user, [
            'body' => $data['body'] ?? '',
            'sender_name' => $data['sender_name'] ?? null,
            'channel' => $data['channel'],
            'whatsapp_template_id' => $whatsappTemplateId,
            'recipients' => $recipients,
        ]);
    }
}
