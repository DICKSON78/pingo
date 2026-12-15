<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactList;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ContactListOwnershipTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_new_list_cannot_include_another_users_contacts(): void
    {
        $user = User::factory()->create();
        $otherContact = Contact::factory()->create();

        $this->actingAs($user)
            ->post(route('contact-lists.store'), [
                'name' => 'VIP',
                'contacts' => [$otherContact->id],
            ])
            ->assertSessionHasErrors('contacts.0');

        $this->assertDatabaseMissing('contact_lists', ['user_id' => $user->id, 'name' => 'VIP']);
    }

    public function test_an_existing_list_cannot_be_given_another_users_contacts(): void
    {
        $user = User::factory()->create();
        $list = ContactList::factory()->for($user)->create();
        $otherContact = Contact::factory()->create();

        $this->actingAs($user)
            ->put(route('contact-lists.update', $list), [
                'name' => $list->name,
                'contacts' => [$otherContact->id],
            ])
            ->assertSessionHasErrors('contacts.0');

        $this->assertSame(0, $list->contacts()->count());
    }

    public function test_a_list_can_include_the_users_own_contacts(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('contact-lists.store'), [
                'name' => 'Customers',
                'contacts' => [$contact->id],
            ])
            ->assertSessionHasNoErrors();

        $list = ContactList::where('user_id', $user->id)->where('name', 'Customers')->firstOrFail();
        $this->assertTrue($list->contacts()->whereKey($contact->id)->exists());
    }
}
