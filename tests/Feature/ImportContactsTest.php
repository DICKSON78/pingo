<?php

namespace Tests\Feature;

use App\Actions\ImportContacts;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ImportContactsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_imports_valid_rows_and_skips_duplicates_and_invalid_rows(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->create(['phone_number' => '+255700000001']);

        $csv = implode("\n", [
            'name,phone_number',
            'Existing,+255700000001',
            'Asha,+255700000002',
            'Asha again,+255700000002',
            ',+255700000003',
            'Bad number,12ab',
            'Juma,+255700000004',
        ]);

        $result = app(ImportContacts::class)->handle($user, $this->writeCsv($csv));

        $this->assertSame(['imported' => 2, 'skipped' => 2, 'invalid' => 2], $result);
        $this->assertSame(3, $user->contacts()->count());
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Asha', 'phone_number' => '+255700000002']);
    }

    public function test_local_numbers_are_imported_with_the_country_code_and_deduplicated(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->create(['phone_number' => '+255700000001']);

        $csv = implode("\n", [
            'name,phone_number',
            'Same as existing,0700000001',
            'Asha,0712 345 678',
            'Asha full,+255712345678',
            'Neema,0654321000',
        ]);

        $result = app(ImportContacts::class)->handle($user, $this->writeCsv($csv));

        $this->assertSame(['imported' => 2, 'skipped' => 2, 'invalid' => 0], $result);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Asha', 'phone_number' => '+255712345678']);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Neema', 'phone_number' => '+255654321000']);
    }

    public function test_imports_large_files_in_batches(): void
    {
        $user = User::factory()->create();

        $rows = ['name,phone_number'];
        for ($i = 1; $i <= 1200; $i++) {
            $rows[] = sprintf('Contact %d,+2557%08d', $i, $i);
        }

        $result = app(ImportContacts::class)->handle($user, $this->writeCsv(implode("\n", $rows)));

        $this->assertSame(1200, $result['imported']);
        $this->assertSame(1200, $user->contacts()->count());
        $this->assertNotNull($user->contacts()->first()->created_at);
    }

    public function test_another_users_contacts_do_not_count_as_duplicates(): void
    {
        $user = User::factory()->create();
        Contact::factory()->create(['phone_number' => '+255700000009']);

        $result = app(ImportContacts::class)->handle($user, $this->writeCsv("name,phone_number\nNeema,+255700000009"));

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'phone_number' => '+255700000009']);
    }

    private function writeCsv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'contacts');
        file_put_contents($path, $contents);

        return $path;
    }
}
