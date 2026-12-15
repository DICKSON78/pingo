<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_a_google_account_is_deleted_by_typing_its_email(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $user->forceFill(['signed_in_with_google' => true])->save();
        $user->contacts()->create(['name' => 'Juma', 'phone_number' => '+255712345678']);
        $user->createToken('integration');

        $this->actingAs($user)
            ->get('/profile')
            ->assertInertia(fn (Assert $page) => $page->where('deleteConfirmation', 'email'));

        $this->actingAs($user)
            ->delete('/profile', ['email_confirmation' => '  Asha@Example.com '])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_google_account_is_kept_when_the_email_does_not_match(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $user->forceFill(['signed_in_with_google' => true])->save();

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['email_confirmation' => 'someone@example.com'])
            ->assertSessionHasErrors('email_confirmation');

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [])
            ->assertSessionHasErrors('email_confirmation');

        $this->assertNotNull($user->fresh());
    }

    public function test_a_password_account_cannot_be_deleted_by_typing_its_email(): void
    {
        $user = User::factory()->create(['email' => 'juma@example.com']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertInertia(fn (Assert $page) => $page->where('deleteConfirmation', 'password'));

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['email_confirmation' => 'juma@example.com'])
            ->assertSessionHasErrors('password');

        $this->assertNotNull($user->fresh());
    }

    public function test_the_only_admin_cannot_delete_their_account(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertNotNull($admin->fresh());

        User::factory()->create()->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertNull($admin->fresh());
    }
}
