<?php

namespace App\Actions;

use App\Exceptions\TextifyException;
use App\Models\Contact;
use App\Models\User;
use App\Services\Textify\TextifyClient;

final class SyncTextifyContacts
{
    public function __construct(private readonly TextifyClient $client) {}

    /**
     * @return array{imported: int, updated: int, skipped: int}
     *
     * @throws TextifyException
     */
    public function handle(User $user): array
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($this->client->contacts() as $contact) {
            $phone = trim((string) ($contact['phone_number'] ?? ''));

            if ($phone === '') {
                $skipped++;

                continue;
            }

            $name = trim(collect([
                $contact['first_name'] ?? null,
                $contact['middle_name'] ?? null,
                $contact['last_name'] ?? null,
            ])->filter()->implode(' ')) ?: 'Imported contact';

            $textifyId = (string) ($contact['id'] ?? '');

            $existing = Contact::where('user_id', $user->id)
                ->when($textifyId !== '', fn ($query) => $query->where('provider_contact_id', $textifyId))
                ->orWhere(function ($query) use ($user, $phone) {
                    $query->where('user_id', $user->id)->where('phone_number', $phone);
                })
                ->first();

            if ($existing !== null) {
                $existing->update([
                    'name' => $name,
                    'phone_number' => $phone,
                    'provider_contact_id' => $textifyId !== '' ? $textifyId : $existing->provider_contact_id,
                ]);
                $updated++;

                continue;
            }

            $user->contacts()->create([
                'name' => $name,
                'phone_number' => $phone,
                'provider_contact_id' => $textifyId !== '' ? $textifyId : null,
            ]);
            $imported++;
        }

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }
}
