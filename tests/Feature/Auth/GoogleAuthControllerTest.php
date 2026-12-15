<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

        $response->assertRedirect(route('contacts.index'));
        $response->assertSessionHas('googleContactsPrompt', true);
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
            'avatar_url' => 'https://example.com/avatar.jpg',
            'signed_in_with_google' => true,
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

    public function test_a_returning_user_goes_to_the_dashboard_with_an_updated_photo(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $this->fakeGoogleUser(SocialiteUser::fake([
            'email' => 'asha@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/new-photo',
        ]));

        $this->get('/auth/google/callback')
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionMissing('googleContactsPrompt');

        $this->assertSame('https://lh3.googleusercontent.com/a/new-photo', $user->fresh()->avatar_url);
    }

    public function test_a_photo_address_that_is_not_https_is_ignored(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser(SocialiteUser::fake(['email' => 'neema@example.com', 'avatar' => 'javascript:alert(1)']));

        $this->get('/auth/google/callback');

        $this->assertNull(User::firstWhere('email', 'neema@example.com')->avatar_url);
    }

    public function test_contacts_import_asks_google_for_read_only_contacts_access(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create();

        $location = (string) $this->actingAs($user)->get(route('auth.google.contacts'))->headers->get('Location');

        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/contacts.readonly'), $location);
        $this->assertStringContainsString('include_granted_scopes=true', $location);
    }

    public function test_contacts_import_needs_a_signed_in_user(): void
    {
        $this->configureGoogle();

        $this->get(route('auth.google.contacts'))->assertRedirect(route('login'));
    }

    public function test_google_contacts_are_imported_into_a_group(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create();
        Http::fake([
            'people.googleapis.com/*' => Http::response(['connections' => [
                ['names' => [['displayName' => 'Asha']], 'phoneNumbers' => [['value' => '0712 345 678']]],
            ]]),
        ]);
        $this->fakeGoogleUser(SocialiteUser::fake([
            'email' => $user->email,
            'token' => 'contacts-token',
            'approvedScopes' => ['openid', 'https://www.googleapis.com/auth/contacts.readonly'],
        ]));

        $this->actingAs($user)
            ->withSession(['google_oauth_intent' => 'contacts'])
            ->get('/auth/google/callback')
            ->assertRedirect(route('contacts.index'))
            ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'success' && str_contains($flash['message'], '1 contact(s) imported'));

        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'name' => 'Asha', 'phone_number' => '+255712345678']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer contacts-token'));
    }

    public function test_nothing_is_imported_when_contacts_permission_is_unticked(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create();
        Http::fake();
        $this->fakeGoogleUser(SocialiteUser::fake(['email' => $user->email, 'approvedScopes' => ['openid', 'email']]));

        $this->actingAs($user)
            ->withSession(['google_oauth_intent' => 'contacts'])
            ->get('/auth/google/callback')
            ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error');

        Http::assertNothingSent();
        $this->assertSame(0, $user->contacts()->count());
    }

    private function fakeGoogleUser(SocialiteUser $socialiteUser): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
