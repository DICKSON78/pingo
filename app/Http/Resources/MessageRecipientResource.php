<?php

namespace App\Http\Resources;

use App\Models\MessageRecipient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MessageRecipient */
class MessageRecipientResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone_number' => $this->phone_number,
            'status' => $this->status->value,
            'gateway_message_id' => $this->gateway_message_id,
            'error' => $this->error,
            'sent_at' => $this->sent_at?->toISOString(),
        ];
    }
}
