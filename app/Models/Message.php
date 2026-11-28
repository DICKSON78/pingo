<?php

namespace App\Models;

use App\MessageStatus;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['body', 'sender_name', 'channel', 'whatsapp_template_id', 'status', 'scheduled_at', 'recipient_count', 'sent_count', 'failed_count', 'credits_used'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'scheduled_at' => 'datetime',
        ];
    }

    /**
     * The user that owns the message.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The recipients of the message.
     *
     * @return HasMany<MessageRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /**
     * Scope implicit route bindings to the authenticated user.
     *
     * @param  Builder<Message>  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder<Message>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where('user_id', auth('sanctum')->id() ?? auth()->id());
    }
}
