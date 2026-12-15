<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_token_keeps_working_after_logout_and_five_idle_minutes(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('developer.tokens.store'), ['name' => 'Production', 'scopes' => ['reports:read']]);
        $plainToken = session('new_token');
        $this->post('/logout');

        $this->travel(10)->minutes();
        $this->getApi($plainToken, '/api/v1/me')->assertOk();
        $this->getApi($plainToken, '/api/v1/messages')->assertOk();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_token_keeps_working_after_the_web_idle_timeout(): void
    {
        config()->set('session.idle_timeout_minutes', 5);
        $user = User::factory()->create();
        $plainToken = $user->createToken('Integration', ['reports:read'])->plainTextToken;

        $this->withSession(['last_activity' => now()->subMinutes(6)->getTimestamp()])
            ->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->getApi($plainToken, '/api/v1/me')->assertOk();
    }

    public function test_only_a_hash_of_the_token_is_stored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('developer.tokens.store'), ['name' => 'Production', 'scopes' => ['sms:send']]);
        $plainToken = session('new_token');
        [$id, $secret] = explode('|', $plainToken, 2);

        $this->assertStringStartsWith('pingo_', $secret);
        $stored = PersonalAccessToken::findOrFail($id);
        $this->assertSame(hash('sha256', $secret), $stored->token);
        $this->assertSame(['sms:send'], $stored->abilities);
    }

    public function test_a_browser_session_cannot_call_the_api(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_revoked_token_is_rejected_immediately(): void
    {
        $user = User::factory()->create();
        $newToken = $user->createToken('Integration', ['reports:read']);

        $this->actingAs($user)->delete(route('developer.tokens.destroy', $newToken->accessToken->id));

        $this->getApi($newToken->plainTextToken, '/api/v1/me')->assertUnauthorized();
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $plainToken = $user->createToken('Integration', ['*'], now()->addDay())->plainTextToken;

        $this->travel(2)->days();

        $this->getApi($plainToken, '/api/v1/me')->assertUnauthorized();
    }

    public function test_a_token_without_the_required_permission_is_forbidden(): void
    {
        $user = User::factory()->create();
        $plainToken = $user->createToken('Reports only', ['reports:read'])->plainTextToken;

        $this->getApi($plainToken, '/api/v1/messages')->assertOk();
        $this->forgetGuards();
        $this->withToken($plainToken)
            ->postJson('/api/v1/messages', ['channel' => 'sms', 'body' => 'Hi', 'recipients' => ['0712345678']])
            ->assertForbidden();
        $this->getApi($plainToken, '/api/v1/contacts')->assertForbidden();
    }

    public function test_tokens_created_before_permissions_existed_keep_full_access(): void
    {
        $user = User::factory()->create();
        $plainToken = $user->createToken('Legacy')->plainTextToken;

        $this->getApi($plainToken, '/api/v1/messages')->assertOk();
        $this->getApi($plainToken, '/api/v1/contacts')->assertOk();
    }

    public function test_rotation_issues_a_new_token_and_keeps_the_old_one_working_during_the_grace_period(): void
    {
        config()->set('sanctum.rotation_grace_hours', 24);
        $user = User::factory()->create();
        $oldToken = $user->createToken('Production', ['reports:read', 'sms:send'], now()->addDays(30));

        $this->actingAs($user)
            ->post(route('developer.tokens.rotate', $oldToken->accessToken->id))
            ->assertSessionHas('new_token');
        $newPlainToken = session('new_token');

        $replacement = PersonalAccessToken::findOrFail(explode('|', $newPlainToken)[0]);
        $this->assertSame(['reports:read', 'sms:send'], $replacement->abilities);
        $this->assertSame('Production', $replacement->name);
        $this->assertTrue($replacement->expires_at->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()));
        $this->assertNotNull($oldToken->accessToken->fresh()->rotated_at);

        $this->getApi($oldToken->plainTextToken, '/api/v1/me')->assertOk();
        $this->getApi($newPlainToken, '/api/v1/me')->assertOk();

        $this->travel(25)->hours();

        $this->getApi($oldToken->plainTextToken, '/api/v1/me')->assertUnauthorized();
        $this->getApi($newPlainToken, '/api/v1/me')->assertOk();
    }

    public function test_a_replaced_token_cannot_be_rotated_again(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Production')->accessToken;

        $this->actingAs($user)->post(route('developer.tokens.rotate', $token->id));
        $this->actingAs($user)
            ->post(route('developer.tokens.rotate', $token->id))
            ->assertSessionHas('flash.type', 'error');

        $this->assertSame(2, $user->tokens()->count());
    }

    public function test_user_cannot_rotate_another_users_token(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('Owner token')->accessToken;

        $this->actingAs(User::factory()->create())
            ->post(route('developer.tokens.rotate', $token->id))
            ->assertSessionHas('flash.type', 'error');

        $this->assertSame(1, $owner->tokens()->count());
        $this->assertNull($token->fresh()->rotated_at);
    }

    public function test_last_used_time_is_written_at_most_once_a_minute(): void
    {
        $user = User::factory()->create();
        $newToken = $user->createToken('Integration');

        $this->getApi($newToken->plainTextToken, '/api/v1/me')->assertOk();
        $firstUse = $newToken->accessToken->fresh()->last_used_at;
        $this->assertNotNull($firstUse);

        $this->travel(30)->seconds();
        $this->getApi($newToken->plainTextToken, '/api/v1/me')->assertOk();
        $this->assertTrue($firstUse->eq($newToken->accessToken->fresh()->last_used_at));

        $this->travel(61)->seconds();
        $this->getApi($newToken->plainTextToken, '/api/v1/me')->assertOk();
        $this->assertTrue($newToken->accessToken->fresh()->last_used_at->gt($firstUse));
    }

    public function test_creating_a_token_requires_valid_permissions_and_expiry(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('developer.tokens.store'), ['name' => 'No scopes', 'scopes' => []])
            ->assertSessionHasErrors('scopes');

        $this->actingAs($user)
            ->post(route('developer.tokens.store'), ['name' => 'Bad', 'scopes' => ['admin:all'], 'expires_in_days' => 7])
            ->assertSessionHasErrors(['scopes.0', 'expires_in_days']);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_token_can_be_created_with_an_expiry(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('developer.tokens.store'), ['name' => 'Temporary', 'scopes' => ['otp:send'], 'expires_in_days' => 30])
            ->assertSessionHasNoErrors();

        $token = $user->tokens()->firstOrFail();
        $this->assertTrue($token->expires_at->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()));
    }

    /**
     * Call the API as a fresh client, so no user cached from an earlier request leaks into this one.
     */
    private function getApi(string $plainToken, string $uri): TestResponse
    {
        $this->forgetGuards();

        return $this->withToken($plainToken)->getJson($uri);
    }

    private function forgetGuards(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
    }
}
