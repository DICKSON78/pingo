<?php

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Message */
class MessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'channel' => $this->channel,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'sender_name' => $this->sender_name,
            'recipient_count' => $this->recipient_count,
            'sent_count' => $this->sent_count,
            'failed_count' => $this->failed_count,
            'delivered_count' => $this->delivered_count,
            'undelivered_count' => $this->undelivered_count,
            'segment_count' => $this->segment_count,
            'credits_per_recipient' => $this->credits_per_recipient,
            'credits_used' => $this->credits_used,
            'scheduled_at' => $this->scheduled_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
