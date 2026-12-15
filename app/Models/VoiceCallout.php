<?php

namespace App\Models;

use Database\Factories\VoiceCalloutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'language', 'message', 'reference', 'callout_id', 'status', 'total', 'reserved', 'credits_reserved', 'credits_charged', 'settled_at'])]
class VoiceCallout extends Model
{
    /** @use HasFactory<VoiceCalloutFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'reserved' => 'decimal:2',
            'credits_reserved' => 'integer',
            'credits_charged' => 'integer',
            'settled_at' => 'datetime',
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
     * @param  Builder<VoiceCallout>  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder<VoiceCallout>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where('user_id', auth()->id());
    }
}
