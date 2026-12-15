<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\User;
use App\Support\PhoneNumber;

/**
 * Imports contacts from a CSV file containing name and phone_number columns.
 */
final class ImportContacts
{
    private const BATCH_SIZE = 500;

    /**
     * @return array{imported: int, skipped: int, invalid: int}
     */
    public function handle(User $user, string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return ['imported' => 0, 'skipped' => 0, 'invalid' => 0];
        }

        try {
            $result = $this->importRows($user, $this->csvRows($handle));
        } finally {
            fclose($handle);
        }

        unset($result['phone_numbers']);

        return $result;
    }

    /**
     * Saves new contacts, skipping numbers the user already has or that appear twice.
     * Numbers are stored as +255712345678 whatever form they arrive in.
     *
     * @param  iterable<int, array{name: string, phone_number: string}>  $rows
     * @return array{imported: int, skipped: int, invalid: int, phone_numbers: array<int, string>}
     */
    public function importRows(User $user, iterable $rows): array
    {
        $imported = 0;
        $skipped = 0;
        $invalid = 0;
        $batch = [];
        $validNumbers = [];

        // One query up front instead of one lookup per row; also catches numbers repeated within the input.
        $knownNumbers = array_fill_keys(
            $user->contacts()->pluck('phone_number')->all(),
            true,
        );

        foreach ($rows as $row) {
            $name = mb_substr(trim($row['name']), 0, 255);
            $phoneNumber = PhoneNumber::forContact($row['phone_number']);

            if ($name === '' || $phoneNumber === null) {
                $invalid++;

                continue;
            }

            $validNumbers[$phoneNumber] = true;

            if (isset($knownNumbers[$phoneNumber])) {
                $skipped++;

                continue;
            }

            $knownNumbers[$phoneNumber] = true;
            $batch[] = ['name' => $name, 'phone_number' => $phoneNumber];
            $imported++;

            if (count($batch) >= self::BATCH_SIZE) {
                $this->insertBatch($user, $batch);
                $batch = [];
            }
        }

        $this->insertBatch($user, $batch);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'invalid' => $invalid,
            'phone_numbers' => array_keys($validNumbers),
        ];
    }

    /**
     * @param  resource  $handle
     * @return \Generator<int, array{name: string, phone_number: string}>
     */
    private function csvRows($handle): \Generator
    {
        $isFirstRow = true;

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if ($isFirstRow) {
                $isFirstRow = false;

                continue;
            }

            yield ['name' => (string) ($row[0] ?? ''), 'phone_number' => (string) ($row[1] ?? '')];
        }
    }

    /**
     * @param  array<int, array{name: string, phone_number: string}>  $rows
     */
    private function insertBatch(User $user, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $now = now();

        Contact::insertOrIgnore(array_map(fn (array $row): array => [
            'user_id' => $user->id,
            'name' => $row['name'],
            'phone_number' => $row['phone_number'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows));
    }
}
