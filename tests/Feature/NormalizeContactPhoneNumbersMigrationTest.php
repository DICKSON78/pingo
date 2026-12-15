<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NormalizeContactPhoneNumbersMigrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_local_contact_numbers_get_the_country_code_without_merging_duplicates(): void
    {
        $user = User::factory()->create();
        $local = Contact::factory()->for($user)->create(['phone_number' => '0745000001']);
        $duplicate = Contact::factory()->for($user)->create(['phone_number' => '0712000002']);
        Contact::factory()->for($user)->create(['phone_number' => '+255712000002']);
        $foreign = Contact::factory()->for($user)->create(['phone_number' => '15551234567']);

        $migration = require database_path('migrations/2026_12_15_112503_normalize_contact_phone_numbers.php');
        $migration->up();

        $this->assertSame('+255745000001', $local->fresh()->phone_number);
        $this->assertSame('0712000002', $duplicate->fresh()->phone_number);
        $this->assertSame('15551234567', $foreign->fresh()->phone_number);
    }
}
