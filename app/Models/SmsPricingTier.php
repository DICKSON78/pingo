<?php

namespace App\Models;

use Database\Factories\SmsPricingTierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['min_quantity', 'max_quantity', 'price_per_sms', 'sort_order'])]
class SmsPricingTier extends Model
{
    /** @use HasFactory<SmsPricingTierFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'price_per_sms' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }
}
