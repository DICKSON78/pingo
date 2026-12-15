<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function localNumbers(): array
    {
        return [
            'starts with 07' => ['0712345678', '+255712345678'],
            'starts with 06' => ['0612345678', '+255612345678'],
            'with spaces' => ['0712 345 678', '+255712345678'],
            'without plus' => ['255712345678', '+255712345678'],
            'kenyan' => ['+254712345678', '+254712345678'],
        ];
    }

    #[DataProvider('localNumbers')]
    public function test_local_numbers_are_saved_with_the_country_code(string $typed, string $saved): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('contacts.store'), ['name' => 'Juma', 'phone_number' => $typed])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'phone_number' => $saved]);
    }

    public function test_the_same_number_in_local_form_is_a_duplicate(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->create(['phone_number' => '+255712345678']);

        $this->actingAs($user)
            ->post(route('contacts.store'), ['name' => 'Juma again', 'phone_number' => '0712345678'])
            ->assertSessionHasErrors('phone_number');

        $this->assertSame(1, $user->contacts()->count());
    }

    public function test_the_api_saves_local_numbers_with_the_country_code(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['contacts:manage']);

        $this->postJson('/api/v1/contacts', ['name' => 'Asha', 'phone_number' => '0754123456'])
            ->assertCreated();

        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'phone_number' => '+255754123456']);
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
