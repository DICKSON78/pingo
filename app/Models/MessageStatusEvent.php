<?php

namespace App\Models;

use App\RecipientStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a recipient's append-only delivery history.
 */
#[Fillable(['message_recipient_id', 'status', 'provider_status', 'occurred_at'])]
class MessageStatusEvent extends Model
{
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecipientStatus::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MessageRecipient, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(MessageRecipient::class, 'message_recipient_id');
    }
}
