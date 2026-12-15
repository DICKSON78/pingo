<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_logout_keeps_api_tokens_working(): void
    {
        $user = User::factory()->create();
        $plainToken = $user->createToken('Integration')->plainTextToken;

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->app['auth']->forgetGuards();

        $this->withToken($plainToken)->getJson('/api/v1/me')->assertOk();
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
        $this->assertSame(1, $user->tokens()->count());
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

        Sanctum::actingAs($other, ['*']);

        $this->getJson('/api/v1/messages/'.$message->id)->assertNotFound();
    }

    public function test_api_only_lists_contacts_belonging_to_the_token_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Contact::factory()->for($owner)->create(['phone_number' => '0711111111']);
        Contact::factory()->for($other)->create(['phone_number' => '0722222222']);

        Sanctum::actingAs($other, ['*']);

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

    public function test_sessions_expire_after_five_minutes(): void
    {
        $this->assertSame(5, (int) config('session.lifetime'));
    }

    public function test_keep_alive_refreshes_the_idle_timer(): void
    {
        config()->set('session.idle_timeout_minutes', 5);
        $user = User::factory()->create();

        $this->withSession(['last_activity' => now()->subMinutes(4)->getTimestamp()])
            ->actingAs($user)
            ->post(route('session.keep-alive'))
            ->assertNoContent();

        $this->assertGreaterThan(now()->subMinute()->getTimestamp(), (int) session('last_activity'));
    }

    public function test_keep_alive_requires_login(): void
    {
        $this->post(route('session.keep-alive'))->assertRedirect(route('login'));
    }

    public function test_login_page_explains_an_idle_sign_out(): void
    {
        $this->get(route('login', ['timeout' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('status', 'Your session ended after 5 minutes of inactivity. Please sign in again.'));
    }

    public function test_remember_me_is_not_honoured_at_login(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->remember_token, $user->fresh()->remember_token);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertStringStartsNotWith('remember_web_', $cookie->getName());
        }
    }

    public function test_repeated_provider_actions_are_rate_limited(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['otp:send']);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/otp/send', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/otp/send', [])->assertTooManyRequests();
    }

    public function test_registration_is_rate_limited(): void
    {
        $this->freezeTime();

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post('/register', []);
        }

        // The browser form gets a readable message under the email field instead of a bare 429 page.
        $this->from('/register')
            ->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please try again in 1 minute(s).']);

        $this->postJson('/register', [])->assertTooManyRequests();
    }
}
