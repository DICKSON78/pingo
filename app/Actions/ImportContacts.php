<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\User;

/**
 * Imports contacts from a CSV file containing name and phone_number columns.
 */
final class ImportContacts
{
    /**
     * @return array{imported: int, skipped: int, invalid: int}
     */
    public function handle(User $user, string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return ['imported' => 0, 'skipped' => 0, 'invalid' => 0];
        }

        $imported = 0;
        $skipped = 0;
        $invalid = 0;
        $isFirstRow = true;

        while (($row = fgetcsv($handle)) !== false) {
            if ($isFirstRow) {
                $isFirstRow = false;

                continue;
            }

            $name = trim((string) ($row[0] ?? ''));
            $phoneNumber = trim((string) ($row[1] ?? ''));

            if ($name === '' || ! preg_match('/^\+?\d{9,15}$/', $phoneNumber)) {
                $invalid++;

                continue;
            }

            $existingContact = Contact::where('user_id', $user->id)
                ->where('phone_number', $phoneNumber)
                ->exists();

            if ($existingContact) {
                $skipped++;

                continue;
            }

            Contact::create([
                'user_id' => $user->id,
                'name' => $name,
                'phone_number' => $phoneNumber,
            ]);

            $imported++;
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped, 'invalid' => $invalid];
    }
}
