<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.textify.api_key', 'test-key');
        Http::fake(['*/otps/verify' => Http::response(['success' => true, 'data' => null])]);
    }

    public function test_otp_codes_for_one_number_can_only_be_guessed_a_few_times(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->actingAs($user)
                ->post(route('otp.verify'), ['code' => 100000 + $attempt, 'phone_number' => '0712345678'])
                ->assertSessionHas('flash.type', 'success');
        }

        // The same number in another format shares the limit.
        $this->actingAs($user)
            ->from(route('otp.index'))
            ->post(route('otp.verify'), ['code' => 123456, 'phone_number' => '+255712345678'])
            ->assertRedirect(route('otp.index'))
            ->assertSessionHas('flash.type', 'error')
            ->assertSessionHas('flash.message', fn (string $message) => str_starts_with($message, 'Too many attempts.'));

        Http::assertSentCount(5);

        // Other numbers are not affected.
        $this->actingAs($user)
            ->post(route('otp.verify'), ['code' => 123456, 'phone_number' => '0787654321'])
            ->assertSessionHas('flash.type', 'success');
    }

    public function test_api_otp_verification_returns_too_many_requests_after_the_limit(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/otp/verify', ['code' => 100000 + $attempt, 'phone_number' => '255712345678'])
                ->assertOk();
        }

        $this->postJson('/api/v1/otp/verify', ['code' => 123456, 'phone_number' => '255712345678'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_purchases_are_limited_so_a_phone_cannot_be_flooded_with_payment_prompts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->actingAs($user)
                ->post(route('credits.packages.store'), [])
                ->assertSessionHasErrors();
        }

        $this->actingAs($user)
            ->post(route('credits.packages.store'), [])
            ->assertSessionHas('flash.type', 'error')
            ->assertSessionDoesntHaveErrors();
    }

    public function test_one_address_cannot_try_passwords_across_many_accounts(): void
    {
        $this->freezeTime();

        foreach (range(1, 20) as $attempt) {
            $this->post(route('login'), ['email' => "person{$attempt}@example.com", 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        $this->from(route('login'))
            ->post(route('login'), ['email' => 'another@example.com', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please try again in 1 minute(s).'])
            ->assertSessionHasInput('email', 'another@example.com')
            ->assertSessionMissing('_old_input.password');
    }
}
