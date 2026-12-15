<?php

namespace App\Actions;

use App\Models\User;
use Generator;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Copies the phone numbers in a user's Google Contacts into Pingo and puts them in a
 * "Google Contacts" group, so they can be messaged at once. The Google access token is
 * used for this one import and never stored.
 */
final class ImportGoogleContacts
{
    public const SCOPE = 'https://www.googleapis.com/auth/contacts.readonly';

    public const GROUP_NAME = 'Google Contacts';

    private const CONNECTIONS_URL = 'https://people.googleapis.com/v1/people/me/connections';

    private const PAGE_SIZE = 1000;

    /** Stops a runaway import: 50 pages is 50,000 Google contacts. */
    private const MAX_PAGES = 50;

    public function __construct(private readonly ImportContacts $importContacts) {}

    /**
     * @return array{imported: int, skipped: int, invalid: int, group_id: int|null}
     *
     * @throws RequestException when Google refuses the request.
     */
    public function handle(User $user, string $accessToken): array
    {
        $result = $this->importContacts->importRows($user, $this->rows($accessToken));

        $groupId = null;

        if ($result['phone_numbers'] !== []) {
            $group = $user->contactLists()->firstOrCreate(['name' => self::GROUP_NAME]);
            $groupId = $group->id;

            foreach (array_chunk($result['phone_numbers'], 1000) as $numbers) {
                $group->contacts()->syncWithoutDetaching(
                    $user->contacts()->whereIn('phone_number', $numbers)->pluck('id')->all(),
                );
            }
        }

        unset($result['phone_numbers']);

        return [...$result, 'group_id' => $groupId];
    }

    /**
     * One row per phone number; a person with two numbers becomes two contacts.
     *
     * @return Generator<int, array{name: string, phone_number: string}>
     */
    private function rows(string $accessToken): Generator
    {
        $pageToken = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(20)
                ->get(self::CONNECTIONS_URL, array_filter([
                    'personFields' => 'names,phoneNumbers',
                    'pageSize' => self::PAGE_SIZE,
                    'sortOrder' => 'FIRST_NAME_ASCENDING',
                    'pageToken' => $pageToken,
                ]))
                ->throw();

            foreach ($response->json('connections', []) as $person) {
                $name = (string) data_get($person, 'names.0.displayName', '');

                foreach (data_get($person, 'phoneNumbers', []) as $phone) {
                    $number = (string) ($phone['canonicalForm'] ?? $phone['value'] ?? '');

                    yield ['name' => $name !== '' ? $name : $number, 'phone_number' => $number];
                }
            }

            $pageToken = $response->json('nextPageToken');

            if (! is_string($pageToken) || $pageToken === '') {
                return;
            }
        }
    }
}
