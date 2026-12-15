<?php

namespace App\Actions;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns a campaign audience (all contacts, lists, picked contacts, typed numbers) into a
 * de-duplicated recipient list, reading contacts in chunks so large address books never
 * have to be held in memory as models.
 */
final class ResolveAudience
{
    /**
     * @param  array{all_contacts?: bool, contacts?: array<int, int>, contact_lists?: array<int, int>, excluded_contacts?: array<int, int>, phone_numbers?: array<int, string>}  $audience
     * @return array{recipients: array<int, array{phone_number: string, contact_id: int|null}>, skipped: int}
     */
    public function handle(User $user, array $audience): array
    {
        $recipients = [];
        $skipped = 0;

        $query = $this->contactQuery($user, $audience);

        $query?->select(['contacts.id', 'contacts.phone_number'])
            ->lazyById(1000, 'contacts.id', 'id')
            ->each(function ($contact) use (&$recipients, &$skipped): void {
                $phoneNumber = PhoneNumber::normalizeAllowed((string) $contact->phone_number);

                if ($phoneNumber === null) {
                    $skipped++;

                    return;
                }

                $recipients[$phoneNumber] ??= ['phone_number' => $phoneNumber, 'contact_id' => $contact->id];
            });

        foreach ($audience['phone_numbers'] ?? [] as $typedNumber) {
            if (! is_string($typedNumber) || trim($typedNumber) === '') {
                continue;
            }

            $phoneNumber = PhoneNumber::normalizeAllowed($typedNumber);

            if ($phoneNumber === null) {
                $skipped++;

                continue;
            }

            $recipients[$phoneNumber] ??= ['phone_number' => $phoneNumber, 'contact_id' => null];
        }

        return ['recipients' => array_values($recipients), 'skipped' => $skipped];
    }

    /**
     * One query covering every contact-based part of the audience, or null when there is none.
     *
     * @param  array{all_contacts?: bool, contacts?: array<int, int>, contact_lists?: array<int, int>, excluded_contacts?: array<int, int>}  $audience
     */
    private function contactQuery(User $user, array $audience): ?Builder
    {
        $allContacts = (bool) ($audience['all_contacts'] ?? false);
        $contactIds = array_values(array_filter(array_map('intval', $audience['contacts'] ?? [])));
        $listIds = array_values(array_filter(array_map('intval', $audience['contact_lists'] ?? [])));
        $excludedIds = array_values(array_filter(array_map('intval', $audience['excluded_contacts'] ?? [])));

        if (! $allContacts && $contactIds === [] && $listIds === []) {
            return null;
        }

        return $user->contacts()->getQuery()
            ->when(! $allContacts, fn (Builder $query) => $query->where(function (Builder $query) use ($contactIds, $listIds, $user): void {
                if ($contactIds !== []) {
                    $query->orWhereIn('contacts.id', $contactIds);
                }

                if ($listIds !== []) {
                    $query->orWhereHas('contactLists', fn (Builder $lists) => $lists
                        ->whereIn('contact_lists.id', $listIds)
                        ->where('contact_lists.user_id', $user->id));
                }
            }))
            ->when($excludedIds !== [], fn (Builder $query) => $query->whereNotIn('contacts.id', $excludedIds));
    }
}
