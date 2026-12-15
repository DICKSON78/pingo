<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirect_redirects_to_login_when_google_is_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get('/auth/google');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Google sign-in is not configured yet.']);
    }

    public function test_redirect_sends_user_to_google_when_configured(): void
    {
        $this->configureGoogle();

        $response = $this->get('/auth/google');

        $response->assertRedirect();
        $this->assertStringStartsWith(
            'https://accounts.google.com/o/oauth2/auth',
            (string) $response->headers->get('Location'),
        );
        $this->assertStringContainsString('client_id=test-client-id', (string) $response->headers->get('Location'));
    }

    public function test_callback_redirects_to_login_when_google_is_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Google sign-in is not configured yet.']);
        $this->assertGuest();
    }

    public function test_callback_creates_user_and_logs_them_in(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser(SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
        ]));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
        ]);
        $this->assertNotNull(User::firstWhere('email', 'jane@example.com')->email_verified_at);
    }

    public function test_redirect_moves_to_callback_host_before_contacting_google(): void
    {
        $this->configureGoogle();

        $response = $this->get('http://127.0.0.1/auth/google');

        $response->assertRedirect(config('app.url').'/auth/google');
    }

    public function test_callback_rejects_unverified_google_email(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->fakeGoogleUser(SocialiteUser::fake([
            'email' => 'jane@example.com',
            'email_verified' => false,
        ]));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotSame($user->id, auth()->id());
    }

    public function test_callback_reuses_existing_user_with_matching_email(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->fakeGoogleUser(SocialiteUser::fake([
            'id' => 'google-123',
            'email' => 'JANE@example.com',
        ]));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame($user->id, auth()->id());
        $this->assertSame(1, User::count());
    }

    public function test_callback_rejects_account_without_email(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser(SocialiteUser::fake(['email' => null]));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Google did not return an email address. Please try again.',
        ]);
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_callback_redirects_to_login_when_google_fails(): void
    {
        $this->configureGoogle();

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new RuntimeException('Invalid token'));

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Google sign-in failed. Please try again.']);
        $this->assertGuest();
    }

    private function configureGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => config('app.url').'/auth/google/callback',
        ]);
    }

    private function fakeGoogleUser(SocialiteUser $socialiteUser): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
