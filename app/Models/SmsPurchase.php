<?php

namespace App\Models;

use App\PurchaseStatus;
use Database\Factories\SmsPurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['buyer_name', 'buyer_email', 'provider_purchase_id', 'bundle_name', 'quantity', 'amount', 'status', 'customer_phone_number', 'reference', 'is_own_account', 'failure_reason'])]
class SmsPurchase extends Model
{
    /** @use HasFactory<SmsPurchaseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'amount' => 'decimal:2',
            'is_own_account' => 'boolean',
        ];
    }

    /**
     * The customer this purchase belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope route bindings to the authenticated user.
     *
     * @param  mixed  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return mixed
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where('user_id', auth()->id());
    }
}
