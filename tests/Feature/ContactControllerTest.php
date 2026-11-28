<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $this->get(route('contacts.index'))->assertRedirect(route('login'));
    }

    public function test_rejects_an_invalid_phone_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('contacts.store'), [
                'name' => 'Juma',
                'phone_number' => 'not-a-phone-number',
            ])
            ->assertSessionHasErrors('phone_number');

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_creates_a_contact_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('contacts.store'), [
                'name' => 'Juma',
                'phone_number' => '+255712345678',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('contacts', [
            'user_id' => $user->id,
            'name' => 'Juma',
            'phone_number' => '+255712345678',
        ]);
    }

    public function test_returns_not_found_for_another_users_contact(): void
    {
        $otherUser = User::factory()->create();
        $contact = Contact::factory()->for($otherUser)->create();
        $originalName = $contact->name;

        $this->actingAs(User::factory()->create())
            ->put(route('contacts.update', $contact), [
                'name' => 'Stolen',
                'phone_number' => '+255799999999',
            ])
            ->assertNotFound();

        $this->assertSame($originalName, $contact->fresh()->name);
    }
}
