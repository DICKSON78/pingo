<?php

namespace App\Models;

use Database\Factories\OtpRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['phone_number', 'channel', 'brand_name', 'sender_name', 'status', 'credits_charged'])]
class OtpRequest extends Model
{
    /** @use HasFactory<OtpRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'credits_charged' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
