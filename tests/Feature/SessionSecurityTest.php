<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_pages_are_not_stored_in_browser_cache(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_logout_response_is_not_stored_in_browser_cache(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_dashboard_requires_login_after_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_logout_revokes_api_tokens_created_by_the_user(): void
    {
        $user = User::factory()->create();
        $plainToken = $user->createToken('Integration')->plainTextToken;

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->withToken($plainToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_dashboard_logs_out_after_five_minutes_of_inactivity(): void
    {
        config()->set('session.idle_timeout_minutes', 5);
        $user = User::factory()->create();
        $user->createToken('Integration');

        $response = $this->withSession([
            'last_activity' => now()->subMinutes(6)->getTimestamp(),
        ])->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your session ended after 5 minutes of inactivity. Please sign in again.');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertGuest();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_activity_keeps_user_signed_in_and_refreshes_idle_timer(): void
    {
        config()->set('session.idle_timeout_minutes', 5);
        $user = User::factory()->create();

        $this->withSession([
            'last_activity' => now()->subMinutes(4)->getTimestamp(),
        ])->actingAs($user)->get('/dashboard')->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertGreaterThan(now()->subMinute()->getTimestamp(), (int) session('last_activity'));
    }

    public function test_api_cannot_read_another_users_message(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $message = Message::factory()->for($owner)->create();

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/messages/'.$message->id)->assertNotFound();
    }

    public function test_api_only_lists_contacts_belonging_to_the_token_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Contact::factory()->for($owner)->create(['phone_number' => '0711111111']);
        Contact::factory()->for($other)->create(['phone_number' => '0722222222']);

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/contacts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.phone_number', '0722222222');
    }

    public function test_user_cannot_revoke_another_users_api_token(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $token = $owner->createToken('Owner token')->accessToken;

        $this->actingAs($other)
            ->delete(route('developer.tokens.destroy', $token->id))
            ->assertRedirect();

        $this->assertSame(1, $owner->tokens()->count());
    }
}
