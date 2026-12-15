<?php

namespace App\Models;

use App\BillableChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ChannelRate extends Model
{
    private const CACHE_KEY = 'billing.channel_rates';

    protected $primaryKey = 'channel';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['channel', 'credits_per_unit', 'unit_seconds'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => BillableChannel::class,
            'credits_per_unit' => 'integer',
            'unit_seconds' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Credits charged per unit of a channel. Rates are cached until an admin changes one.
     */
    public static function creditsFor(BillableChannel $channel): int
    {
        return self::allRates()[$channel->value]['credits_per_unit'] ?? 1;
    }

    /**
     * The length of one billed block for time-based channels, in seconds.
     */
    public static function unitSecondsFor(BillableChannel $channel): int
    {
        return max(1, (int) (self::allRates()[$channel->value]['unit_seconds'] ?? 30));
    }

    /**
     * @return array<string, array{credits_per_unit: int, unit_seconds: int|null}>
     */
    private static function allRates(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::query()
            ->get()
            ->mapWithKeys(fn (self $rate): array => [$rate->channel->value => [
                'credits_per_unit' => $rate->credits_per_unit,
                'unit_seconds' => $rate->unit_seconds,
            ]])
            ->all());
    }
}
