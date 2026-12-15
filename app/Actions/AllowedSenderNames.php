<?php

namespace App\Actions;

use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

use function Illuminate\Support\defer;

final class AllowedSenderNames
{
    public const CACHE_KEY = 'textify.sender_names';

    /**
     * How long the provider's list counts as fresh. Older lists are still served at once
     * and refreshed after the response, so no page waits on the provider.
     */
    private const FRESH_SECONDS = 600;

    /**
     * How long a list may be kept at all; after this it is fetched before responding.
     */
    private const KEEP_SECONDS = 86400;

    public function __construct(private readonly TextifyClient $client) {}

    /**
     * Approved sender names the user is allowed to send with.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function for(Authenticatable $user): array
    {
        if (! $this->client->isConfigured()) {
            return [];
        }

        try {
            $senderNames = $this->all();
        } catch (TextifyException $exception) {
            report($exception);

            return [];
        }

        $customerId = (string) (data_get($user, 'provider_customer_id') ?? '');

        return collect($senderNames)
            ->filter(fn (array $item): bool => ($item['status'] ?? null) === 'approved'
                && ! ($item['is_disabled'] ?? false)
                && ! in_array(mb_strtolower((string) ($item['name'] ?? '')), ['textify', 'mauzo plus'], true)
                && $this->isAssignedTo($item, $customerId))
            ->map(fn (array $item): array => [
                'id' => (string) ($item['id'] ?? ''),
                'name' => (string) $item['name'],
            ])
            ->values()
            ->all();
    }

    /**
     * Every sender name on the provider account, served from cache (stale-while-revalidate).
     *
     * An empty list is never cached, so a newly approved sender name shows up on the next request.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function all(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && is_array($cached['names'] ?? null) && $cached['names'] !== []) {
            if ((int) ($cached['fetched_at'] ?? 0) < now()->getTimestamp() - self::FRESH_SECONDS) {
                defer(function (): void {
                    try {
                        $this->refresh();
                    } catch (TextifyException $exception) {
                        report($exception);
                    }
                }, 'refresh-sender-names');
            }

            return $cached['names'];
        }

        return $this->refresh();
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    private function refresh(): array
    {
        $senderNames = $this->client->senderNames();

        if ($senderNames !== []) {
            Cache::put(self::CACHE_KEY, ['names' => $senderNames, 'fetched_at' => now()->getTimestamp()], self::KEEP_SECONDS);
        }

        return $senderNames;
    }

    /**
     * @return array<int, string>
     */
    public function names(Authenticatable $user): array
    {
        return collect($this->for($user))->pluck('name')->values()->all();
    }

    /**
     * @param  array<string, mixed>  $senderName
     */
    private function isAssignedTo(array $senderName, string $customerId): bool
    {
        $users = $senderName['users'] ?? [];

        if (! is_array($users) || $users === []) {
            return true;
        }

        $users = array_map('strval', $users);

        return $customerId !== '' && in_array($customerId, $users, true);
    }
}
