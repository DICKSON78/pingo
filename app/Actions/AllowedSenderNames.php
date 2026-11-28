<?php

namespace App\Actions;

use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

final class AllowedSenderNames
{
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
            $senderNames = Cache::remember('textify.sender_names', now()->addMinutes(10), fn () => $this->client->senderNames());
        } catch (TextifyException) {
            return [];
        }

        $customerId = (string) (data_get($user, 'provider_customer_id') ?? '');

        return collect($senderNames)
            ->filter(fn (array $item): bool => ($item['status'] ?? null) === 'approved'
                && ! ($item['is_disabled'] ?? false)
                && ($item['name'] ?? null) !== 'Textify'
                && $this->isAssignedTo($item, $customerId))
            ->map(fn (array $item): array => [
                'id' => (string) ($item['id'] ?? ''),
                'name' => (string) $item['name'],
            ])
            ->values()
            ->all();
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
