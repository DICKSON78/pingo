<?php

namespace Tests\Feature;

use App\Actions\ImportGoogleContacts;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportGoogleContactsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_every_page_of_google_contacts_is_imported_and_grouped(): void
    {
        $user = User::factory()->create();
        $existing = Contact::factory()->for($user)->create(['name' => 'Already here', 'phone_number' => '+255700000001']);

        Http::fake([
            'people.googleapis.com/*' => Http::sequence()
                ->push([
                    'connections' => [
                        ['names' => [['displayName' => 'Asha Juma']], 'phoneNumbers' => [
                            ['value' => '0712 345 678'],
                            ['value' => '+254 722 000 111', 'canonicalForm' => '+254722000111'],
                        ]],
                        ['names' => [['displayName' => 'Old friend']], 'phoneNumbers' => [['value' => '0700000001']]],
                        ['names' => [['displayName' => 'No number']]],
                    ],
                    'nextPageToken' => 'page-2',
                ])
                ->push([
                    'connections' => [
                        ['phoneNumbers' => [['value' => '0654 321 000']]],
                        ['names' => [['displayName' => 'Abroad']], 'phoneNumbers' => [['value' => '+1 555 123 4567']]],
                    ],
                ]),
        ]);

        $result = app(ImportGoogleContacts::class)->handle($user, 'token');

        $this->assertSame(3, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(1, $result['invalid']);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Asha Juma', 'phone_number' => '+255712345678']);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Asha Juma', 'phone_number' => '+254722000111']);
        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => '0654 321 000', 'phone_number' => '+255654321000']);
        $this->assertSame('Already here', $existing->fresh()->name);

        $group = $user->contactLists()->firstWhere('name', 'Google Contacts');
        $this->assertSame($group->id, $result['group_id']);
        $this->assertSame(4, $group->contacts()->count());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'pageToken=page-2'));
    }

    public function test_importing_again_reuses_the_group_and_adds_no_duplicates(): void
    {
        $user = User::factory()->create();
        Http::fake(['people.googleapis.com/*' => Http::response([
            'connections' => [['names' => [['displayName' => 'Asha']], 'phoneNumbers' => [['value' => '0712345678']]]],
        ])]);

        app(ImportGoogleContacts::class)->handle($user, 'token');
        $second = app(ImportGoogleContacts::class)->handle($user, 'token');

        $this->assertSame(0, $second['imported']);
        $this->assertSame(1, $user->contacts()->count());
        $this->assertSame(1, $user->contactLists()->count());
    }

    public function test_a_google_error_is_reported_and_nothing_is_saved(): void
    {
        $user = User::factory()->create();
        Http::fake(['people.googleapis.com/*' => Http::response(['error' => ['status' => 'PERMISSION_DENIED']], 403)]);

        $this->expectException(RequestException::class);

        try {
            app(ImportGoogleContacts::class)->handle($user, 'token');
        } finally {
            $this->assertSame(0, $user->contacts()->count());
        }
    }
}
