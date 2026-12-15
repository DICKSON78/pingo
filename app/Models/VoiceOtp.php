<?php

namespace App\Models;

use Database\Factories\VoiceOtpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['phone_number', 'language', 'call_id', 'status', 'result', 'credits_charged', 'refunded_at'])]
class VoiceOtp extends Model
{
    /** @use HasFactory<VoiceOtpFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits_charged' => 'integer',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope implicit route bindings to the authenticated user.
     *
     * @param  Builder<VoiceOtp>  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder<VoiceOtp>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where('user_id', auth()->id());
    }
}
